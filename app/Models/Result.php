<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Result extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['exam_session_id', 'candidate_id', 'total_score', 'decision', 'mention', 'breakdown'];

    protected $casts = [
        'breakdown' => 'array',
        'total_score' => 'decimal:2',
    ];

    public function session()
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function candidate()
    {
        return $this->belongsTo(Candidate::class);
    }
}
