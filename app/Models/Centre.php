<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToCentre;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Centre extends Model
{
    use Auditable, BelongsToCentre, HasFactory, SoftDeletes;

    protected $casts = ['active' => 'boolean'];

    protected function centreColumn(): string
    {
        return 'id';
    }

    protected $fillable = ['code', 'name', 'region', 'address', 'contact_email', 'contact_phone', 'active'];

    // Relations
    public function candidates()
    {
        return $this->hasMany(Candidate::class, 'centre_id');
    }

    /** Examens ayant au moins une session dans ce centre. */
    public function exams()
    {
        return $this->belongsToMany(Exam::class, 'exam_sessions')->distinct();
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function examSessions()
    {
        return $this->hasMany(ExamSession::class);
    }
}
