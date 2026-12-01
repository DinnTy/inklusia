<?php

namespace App\Models;

use App\Support\EducationLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kuis, flashcard, atau latihan interaktif. */
class Quiz extends Model
{
    use HasFactory;

    public const TYPES = ['quiz' => 'Kuis / latihan', 'flashcard' => 'Flashcard'];

    protected $fillable = [
        'author_id', 'learning_material_id', 'competency_id', 'title', 'description', 'type',
        'education_level', 'difficulty_level', 'visibility', 'is_published', 'passing_score', 'show_hints',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'show_hints' => 'boolean',
        'difficulty_level' => 'integer',
        'passing_score' => 'integer',
        'author_id' => 'integer',
        'learning_material_id' => 'integer',
        'competency_id' => 'integer',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position')->orderBy('id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(StudentProfile::class, 'quiz_students')->withTimestamps();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function isFlashcard(): bool
    {
        return $this->type === 'flashcard';
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function levelLabel(): string
    {
        return EducationLevel::label($this->education_level);
    }

    public function difficultyLabel(): string
    {
        return EducationLevel::difficultyLabel($this->difficulty_level);
    }

    /** Kuis yang boleh dibuka pengguna (aturan sama dengan materi). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        if ($user->isTeacher()) {
            return $query->where(fn (Builder $w) => $w->where('author_id', $user->id)
                ->orWhere(fn (Builder $p) => $p->where('visibility', 'public')->where('is_published', true)));
        }

        return $query->visibleToStudents($user->relatedStudentIds());
    }

    /** @param array<int> $studentIds */
    public function scopeVisibleToStudents(Builder $query, array $studentIds): Builder
    {
        return $query->where('is_published', true)->where(fn (Builder $w) => $w->where('visibility', 'public')
            ->orWhereHas('students', fn (Builder $s) => $s->whereIn('student_profiles.id', $studentIds ?: [0])));
    }
}
