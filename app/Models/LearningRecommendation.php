<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LearningRecommendation extends Model
{
    protected $fillable = [
        'student_profile_id', 'recommendable_type', 'recommendable_id', 'score', 'reasons',
        'status', 'generated_at', 'opened_at',
    ];

    protected $casts = [
        'reasons' => 'array',
        'generated_at' => 'datetime',
        'opened_at' => 'datetime',
        'score' => 'integer',
        'student_profile_id' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function recommendable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isQuiz(): bool
    {
        return $this->recommendable instanceof Quiz;
    }
}
