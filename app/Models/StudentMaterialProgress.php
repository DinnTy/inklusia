<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentMaterialProgress extends Model
{
    protected $table = 'student_material_progress';

    protected $fillable = [
        'student_profile_id', 'learning_material_id', 'status', 'seconds_spent', 'times_completed',
        'last_format_id', 'started_at', 'completed_at', 'last_seen_at',
    ];

    protected $casts = [
        'seconds_spent' => 'integer',
        'times_completed' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
