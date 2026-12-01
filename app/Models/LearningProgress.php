<?php

namespace App\Models;

use App\Support\AchievementLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan perkembangan belajar siswa (tabel learning_progress).
 * Skala capaian 1-4 hanya dibandingkan dengan diri siswa sendiri.
 */
class LearningProgress extends Model
{
    protected $table = 'learning_progress';

    protected $fillable = [
        'student_profile_id', 'teacher_id', 'subject', 'title', 'note', 'achievement_level',
        'observed_on', 'visible_to_parent', 'visible_to_student',
        'competency_id', 'next_steps', 'home_support',
    ];

    protected $casts = [
        'observed_on' => 'date',
        'achievement_level' => 'integer',
        'visible_to_parent' => 'boolean',
        'visible_to_student' => 'boolean',
        'student_profile_id' => 'integer',
        'teacher_id' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    public function levelLabel(): string
    {
        return AchievementLevel::label($this->achievement_level);
    }
}
