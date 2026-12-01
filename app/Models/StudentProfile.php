<?php

namespace App\Models;

use App\Support\EducationLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id', 'user_id', 'school_id', 'full_name', 'nickname', 'birth_date',
        'education_level', 'grade', 'preferred_format_id', 'communication_preferences',
        'support_notes', 'share_preferences_with_teacher', 'share_progress_with_student',
        'consent_given_at', 'prefers_simplified_text', 'prefers_step_by_step', 'learning_pace',
    ];

    public const PACES = ['relaxed' => 'Santai (lebih banyak pengulangan)', 'normal' => 'Normal', 'fast' => 'Cepat'];

    protected $casts = [
        'birth_date' => 'date',
        'consent_given_at' => 'datetime',
        'share_preferences_with_teacher' => 'boolean',
        'share_progress_with_student' => 'boolean',
        'prefers_simplified_text' => 'boolean',
        'prefers_step_by_step' => 'boolean',
        'parent_id' => 'integer',
        'user_id' => 'integer',
        'school_id' => 'integer',
        'preferred_format_id' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function preferredFormat(): BelongsTo
    {
        return $this->belongsTo(LearningFormat::class, 'preferred_format_id');
    }

    public function learningNeeds(): BelongsToMany
    {
        return $this->belongsToMany(LearningNeed::class, 'student_learning_needs')->withPivot('notes')->withTimestamps();
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'student_teacher_assignments', 'student_profile_id', 'teacher_id')
            ->withPivot(['subject', 'is_active'])
            ->wherePivot('is_active', true)
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StudentTeacherAssignment::class);
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(LearningMaterial::class, 'student_enrollments')->withTimestamps();
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(LearningActivity::class, 'activity_assignments')->withTimestamps();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LearningSubmission::class);
    }

    public function progressNotes(): HasMany
    {
        return $this->hasMany(LearningProgress::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(MaterialAccessLog::class);
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    /** Preferensi format berperingkat (1 = paling disukai). */
    public function formatPreferences(): HasMany
    {
        return $this->hasMany(StudentFormatPreference::class)->orderBy('rank');
    }

    public function materialProgress(): HasMany
    {
        return $this->hasMany(StudentMaterialProgress::class);
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'quiz_students')->withTimestamps();
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function masteries(): HasMany
    {
        return $this->hasMany(CompetencyMastery::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(LearningGoal::class);
    }

    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'student_achievements')->withPivot('awarded_at')->withTimestamps();
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(LearningRecommendation::class);
    }

    /**
     * Kode format berurutan sesuai preferensi. Fallback ke format favorit lama.
     *
     * @return array<int, string>
     */
    public function rankedFormatCodes(): array
    {
        $codes = $this->formatPreferences()->with('format:id,code')->get()
            ->map(fn (StudentFormatPreference $p) => $p->format?->code)->filter()->values()->all();

        if (! $codes && $this->preferredFormat) {
            $codes = [$this->preferredFormat->code];
        }

        return $codes;
    }

    public function totalPoints(): int
    {
        return (int) $this->pointTransactions()->sum('points');
    }

    public function paceLabel(): string
    {
        return self::PACES[$this->learning_pace] ?? self::PACES['normal'];
    }

    public function displayName(): string
    {
        return $this->nickname ? "{$this->full_name} ({$this->nickname})" : $this->full_name;
    }

    public function levelLabel(): string
    {
        return EducationLevel::label($this->education_level);
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }
}
