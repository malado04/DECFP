<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCentre;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamSession extends Model
{
    use Auditable, BelongsToCentre, HasFactory, SoftDeletes;

    protected $fillable = [
        'academic_year',
        'exam_id',
        'centre_id',
        'name',
        'start_date',
        'end_date',
        'type',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // 🔗 Relation correcte avec les candidats
    public function candidates()
    {
        return $this->hasMany(Candidate::class, 'exam_session_id');
    }

    // 🔗 Centre
    public function centre()
    {
        return $this->belongsTo(Centre::class, 'centre_id');
    }

    // 🔗 Examen
    public function exam()
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    // 🔗 Scores
    public function scores()
    {
        return $this->hasMany(Score::class);
    }

    // 🔗 Résultats
    public function results()
    {
        return $this->hasMany(Result::class);
    }

    // 🔗 Signatures de PV
    public function pvSignatures()
    {
        return $this->hasMany(PvSignature::class);
    }

    /**
     * Relation : une session possède plusieurs documents
     */
    public function documents()
    {
        return $this->hasMany(SessionDocument::class, 'exam_session_id');
    }
}
