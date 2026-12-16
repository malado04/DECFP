<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCentre;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Candidate extends Model
{
    use Auditable, BelongsToCentre, HasFactory, SoftDeletes;

    /** Statuts possibles d'un candidat. */
    public const STATUSES = ['inscrit', 'present', 'absent', 'admis', 'ajourné'];

    protected $fillable = [
        // ANO / Identifiants
        'ano_number',
        'ano_number_2',
        'registration_number',
        'n_base',

        // Identité
        'first_name',
        'last_name',
        'sex',
        'birthdate',
        'birth_place',
        'national_id',

        // Contact
        'tel',
        'adresse',

        'provenance',

        // Relations
        'student_id',
        'centre_id',
        'jury_id',
        'exam_id',
        'exam_session_id',

        // Statut
        'status',
    ];

    protected $casts = [
        'birthdate' => 'date',
    ];

    /* =======================
     | Relations
     ======================= */

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function jury()
    {
        return $this->belongsTo(User::class, 'jury_id');
    }

    public function centre()
    {
        return $this->belongsTo(Centre::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function examSession()
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function scores()
    {
        return $this->hasMany(Score::class, 'candidate_id');
    }

    public function documents()
    {
        return $this->hasMany(CandidateDocument::class, 'candidate_id');
    }

    public function results()
    {
        return $this->hasMany(Result::class, 'candidate_id');
    }

    /* =======================
     | Accessors
     ======================= */

    public function getFullNameAttribute(): string
    {
        return strtoupper($this->last_name).' '.ucfirst($this->first_name);
    }

    public function getSexLabelAttribute(): string
    {
        return $this->sex === 'M' ? 'Masculin' : 'Féminin';
    }

    /* =======================
     | Logique métier
     ======================= */

    /**
     * Résultat enregistré du candidat pour une session (calculé par ResultService).
     */
    public function resultForSession($sessionId): ?Result
    {
        return $this->results()->where('exam_session_id', $sessionId)->first();
    }
}
