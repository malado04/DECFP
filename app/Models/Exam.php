<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['code', 'title', 'description', 'min_score', 'meta'];

    protected $casts = [
        'meta' => 'array',
        'min_score' => 'decimal:2',
    ];

    public function competencies()
    {
        return $this->hasMany(Competency::class, 'exam_id');
    }

    public function sessions()
    {
        return $this->hasMany(ExamSession::class, 'exam_id');
    }

    public function candidates()
    {
        return $this->hasMany(Candidate::class, 'exam_id');
    }

    public function ccpWeights()
    {
        return $this->hasMany(CcpWeight::class, 'exam_id');
    }

    public function competenciesWithWeights()
    {
        return $this->competencies()->with('ccpWeight');
    }
}
