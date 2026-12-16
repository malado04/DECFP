<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Durcissement du schéma :
 *  - suppression logique (SoftDeletes) des données d'examen ;
 *  - statuts en chaînes validées par l'application (enums alignés) ;
 *  - décimaux pour moyennes et seuils ;
 *  - colonnes manquantes ou trop strictes corrigées.
 */
return new class extends Migration
{
    private array $softDeleteTables = ['centres', 'exams', 'exam_sessions', 'candidates'];

    public function up(): void
    {
        foreach ($this->softDeleteTables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
        }

        // Statut candidat : ajoute « admis », valeur par défaut « inscrit ».
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('status', 20)->default('inscrit')->change();
        });

        // Statut de note : présent / absent (la validation est portée par validated_at).
        Schema::table('scores', function (Blueprint $table) {
            $table->string('status', 20)->default('present')->change();
        });
        DB::table('scores')->whereNotIn('status', ['present', 'absent'])->update(['status' => 'present']);

        Schema::table('results', function (Blueprint $table) {
            $table->decimal('total_score', 5, 2)->default(0)->change();
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->decimal('min_score', 5, 2)->default(10)->change();
        });
        // Seuils saisis sur une autre échelle que /20 : ramenés à 10/20.
        DB::table('exams')->where(fn ($q) => $q->where('min_score', '>', 20)->orWhere('min_score', '<=', 0))->update(['min_score' => 10]);

        // Le contrôleur des groupes ne fournit pas toujours le centre.
        Schema::table('groups', function (Blueprint $table) {
            $table->foreignId('centre_id')->nullable()->change();
        });

        Schema::table('candidate_documents', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
            $table->string('original_name')->nullable()->after('file_path');
        });

        Schema::table('session_documents', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('file_path');
        });

        Schema::table('centres', fn (Blueprint $t) => $t->index('region'));

        // Table de notifications standard Laravel (l'ancienne ne contenait aucune colonne utile).
        Schema::dropIfExists('notifications');
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::table('centres', fn (Blueprint $t) => $t->dropIndex(['region']));
        Schema::table('session_documents', fn (Blueprint $t) => $t->dropColumn('original_name'));
        Schema::table('candidate_documents', fn (Blueprint $t) => $t->dropColumn('original_name'));

        foreach ($this->softDeleteTables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
    }
};
