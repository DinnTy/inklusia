<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningActivity extends Model
{
    use HasFactory;

    public const TYPES = [
        'task' => 'Tugas',
        'practice' => 'Latihan',
        'reflection' => 'Refleksi',
    ];

    public const RESPONSE_FORMATS = [
        'any' => 'Teks atau file',
        'text' => 'Jawaban teks',
        'file' => 'Unggah file',
    ];

    protected $fillable = [
        'teacher_id', 'learning_material_id', 'title', 'instructions', 'type',
        'response_format', 'due_at', 'max_score',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'max_score' => 'integer',
        'teacher_id' => 'integer',
        'learning_material_id' => 'integer',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(StudentProfile::class, 'activity_assignments')->withTimestamps();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LearningSubmission::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast();
    }
}
