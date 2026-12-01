<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningSubmission extends Model
{
    public const STATUSES = [
        'submitted' => 'Menunggu tinjauan',
        'needs_revision' => 'Perlu perbaikan',
        'completed' => 'Selesai',
    ];

    protected $fillable = [
        'learning_activity_id', 'student_profile_id', 'answer', 'file_path', 'original_name',
        'status', 'score', 'feedback', 'submitted_at', 'reviewed_at', 'reviewed_by',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'score' => 'integer',
        'learning_activity_id' => 'integer',
        'student_profile_id' => 'integer',
        'reviewed_by' => 'integer',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(LearningActivity::class, 'learning_activity_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Skor dalam persen terhadap skor maksimal aktivitas (untuk grafik individual). */
    public function scorePercent(): ?float
    {
        $max = $this->activity?->max_score ?: 100;

        return $this->score === null ? null : round($this->score / $max * 100, 1);
    }
}
