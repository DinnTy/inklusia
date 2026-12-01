<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningGoal extends Model
{
    public const STATUSES = ['active' => 'Sedang dikejar', 'achieved' => 'Tercapai', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'student_profile_id', 'competency_id', 'title', 'description', 'target_mastery',
        'target_date', 'status', 'achieved_at', 'created_by',
    ];

    protected $casts = [
        'target_date' => 'date',
        'achieved_at' => 'datetime',
        'target_mastery' => 'integer',
        'student_profile_id' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Persentase kemajuan menuju target (berdasarkan penguasaan kompetensi bila ada). */
    public function progressPercent(?int $mastery): ?int
    {
        if ($this->status === 'achieved') {
            return 100;
        }
        if ($mastery === null || ! $this->competency_id) {
            return null;
        }

        return (int) min(100, round($mastery / max(1, $this->target_mastery) * 100));
    }
}
