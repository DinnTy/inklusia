<?php

namespace App\Models;

use App\Support\EducationLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LearningMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'author_id',
        'learning_category_id',
        'title',
        'slug',
        'subject',
        'education_level',
        'description',
        'content',
        'visibility',
        'is_published',
        'published_at',
        'simplified_content',
        'steps',
        'difficulty_level',
        'estimated_minutes',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'author_id' => 'integer',
        'learning_category_id' => 'integer',
        'difficulty_level' => 'integer',
        'estimated_minutes' => 'integer',
        'steps' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (LearningMaterial $m) {
            if (blank($m->slug) || $m->isDirty('title')) {
                $base = Str::slug($m->title) ?: 'materi';
                $slug = $base;
                $i = 2;

                while (
                    static::query()
                        ->where('slug', $slug)
                        ->when($m->id, fn ($q) => $q->whereKeyNot($m->id))
                        ->exists()
                ) {
                    $slug = $base . '-' . $i++;
                }

                $m->slug = $slug;
            }

            if ($m->is_published && ! $m->published_at) {
                $m->published_at = now();
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LearningCategory::class, 'learning_category_id');
    }

    /** Kebutuhan dukungan belajar yang sesuai dengan materi ini. */
    public function learningNeeds(): BelongsToMany
    {
        return $this->belongsToMany(
            LearningNeed::class,
            'material_learning_needs'
        )->withTimestamps();
    }

    public function formats(): HasMany
    {
        return $this->hasMany(MaterialFormat::class);
    }

    /**
     * Video bahasa isyarat BISINDO dan SIBI.
     */
    public function signLanguageVideos(): HasMany
    {
        return $this->hasMany(
            SignLanguageVideo::class,
            'learning_material_id'
        );
    }

    public function competencies(): BelongsToMany
    {
        return $this->belongsToMany(
            Competency::class,
            'material_competencies'
        )->withTimestamps();
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function studentProgress(): HasMany
    {
        return $this->hasMany(StudentMaterialProgress::class);
    }

    public function hasSimplified(): bool
    {
        return filled($this->simplified_content);
    }

    /** @return array<int, array{title: string, body: string}> */
    public function stepList(): array
    {
        return collect($this->steps ?? [])
            ->filter(fn ($s) => is_array($s) && filled($s['body'] ?? null))
            ->map(fn ($s) => [
                'title' => (string) ($s['title'] ?? ''),
                'body' => (string) $s['body'],
            ])
            ->values()
            ->all();
    }

    public function difficultyLabel(): string
    {
        return EducationLevel::difficultyLabel($this->difficulty_level);
    }

    /**
     * Materi terbit yang boleh dilihat sekumpulan siswa
     * (dipakai mesin rekomendasi).
     *
     * @param array<int> $studentIds
     */
    public function scopeVisibleToStudents(
        Builder $query,
        array $studentIds
    ): Builder {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $w) use ($studentIds) {
                $w->where('visibility', 'public')
                    ->orWhereHas(
                        'students',
                        fn (Builder $s) => $s->whereIn(
                            'student_profiles.id',
                            $studentIds ?: [0]
                        )
                    );
            });
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(
            StudentProfile::class,
            'student_enrollments'
        )->withTimestamps();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LearningActivity::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(MaterialAccessLog::class);
    }

    /**
     * Materi yang boleh dilihat pengguna tertentu.
     */
    public function scopeVisibleTo(
        Builder $query,
        User $user
    ): Builder {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isTeacher()) {
            return $query->where(function (Builder $w) use ($user) {
                $w->where('author_id', $user->id)
                    ->orWhere(function (Builder $p) {
                        $p->where('visibility', 'public')
                            ->where('is_published', true);
                    });
            });
        }

        $studentIds = $user->relatedStudentIds();

        return $query
            ->where('is_published', true)
            ->where(function (Builder $w) use ($studentIds) {
                $w->where('visibility', 'public')
                    ->orWhereHas(
                        'students',
                        fn (Builder $s) => $s->whereIn(
                            'student_profiles.id',
                            $studentIds ?: [0]
                        )
                    );
            });
    }

    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when(
                $f['q'] ?? null,
                fn (Builder $q, $t) => $q->where(
                    fn (Builder $w) => $w
                        ->where('title', 'like', "%{$t}%")
                        ->orWhere('description', 'like', "%{$t}%")
                )
            )
            ->when(
                $f['subject'] ?? null,
                fn (Builder $q, $v) => $q->where('subject', $v)
            )
            ->when(
                $f['level'] ?? null,
                fn (Builder $q, $v) => $q->where('education_level', $v)
            )
            ->when(
                $f['category'] ?? null,
                fn (Builder $q, $v) => $q->where('learning_category_id', $v)
            )
            ->when(
                $f['need'] ?? null,
                fn (Builder $q, $v) => $q->whereHas(
                    'learningNeeds',
                    fn (Builder $n) => $n->whereKey((int) $v)
                )
            )
            ->when(
                $f['format'] ?? null,
                fn (Builder $q, $v) => $q->whereHas(
                    'formats.format',
                    fn (Builder $x) => $x->where('code', $v)
                )
            );
    }

    public function levelLabel(): string
    {
        return EducationLevel::label($this->education_level);
    }

    public function formatFor(string $code): ?MaterialFormat
    {
        return $this->formats->first(
            fn (MaterialFormat $f) => $f->format?->code === $code
        );
    }
}
