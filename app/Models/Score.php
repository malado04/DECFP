<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    use Auditable, HasFactory;

    /** Statuts de présence à une épreuve. */
    public const STATUSES = ['present', 'absent'];

    protected $fillable = [
        'exam_session_id', 'candidate_id', 'competency_id', 'score', 'status', 'entered_by', 'validated_by', 'validated_at',
    ];

    protected $casts = [
        'validated_at' => 'datetime',
        'score' => 'decimal:2',
    ];

    public function examSession()
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    /** Alias utilisé par les vues. */
    public function session()
    {
        return $this->examSession();
    }

    public function candidate()
    {
        return $this->belongsTo(Candidate::class, 'candidate_id');
    }

    public function competency()
    {
        return $this->belongsTo(Competency::class);
    }

    public function enteredBy()
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function validatedBy()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function getWeightedScoreAttribute()
    {
        if (! $this->competency || $this->score === null) {
            return null;
        }

        return round((float) $this->score * $this->competency->coefficient, 2);
    }
}
