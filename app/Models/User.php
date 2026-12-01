<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'role_id', 'name', 'email', 'phone', 'password', 'status', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $with = ['role'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
        'role_id' => 'integer',
    ];

    // ---------------------------------------------------------------- relations

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class);
    }

    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class);
    }

    /** Profil siswa milik akun login siswa ini. */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'user_id');
    }

    /** Anak-anak yang menjadi tanggung jawab orang tua ini. */
    public function children(): HasMany
    {
        return $this->hasMany(StudentProfile::class, 'parent_id');
    }

    /** Siswa yang ditugaskan kepada guru ini (penugasan aktif). */
    public function assignedStudents(): BelongsToMany
    {
        return $this->belongsToMany(StudentProfile::class, 'student_teacher_assignments', 'teacher_id', 'student_profile_id')
            ->withPivot(['subject', 'is_active'])
            ->wherePivot('is_active', true)
            ->withTimestamps();
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class, 'author_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LearningActivity::class, 'teacher_id');
    }

    public function accessibilityPreference(): HasOne
    {
        return $this->hasOne(AccessibilityPreference::class);
    }

    public function parentConsultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'parent_id');
    }

    public function teacherConsultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'teacher_id');
    }

    // ---------------------------------------------------------------- role helpers

    public function hasRole(string ...$slugs): bool
    {
        return in_array($this->role?->slug, $slugs, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isTeacher(): bool
    {
        return $this->hasRole(Role::TEACHER);
    }

    public function isParent(): bool
    {
        return $this->hasRole(Role::PARENT);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(Role::STUDENT);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function dashboardRoute(): string
    {
        return match ($this->role?->slug) {
            Role::ADMIN => 'admin.dashboard',
            Role::TEACHER => 'teacher.dashboard',
            Role::PARENT => 'parent.dashboard',
            Role::STUDENT => 'student.dashboard',
            default => 'home',
        };
    }

    /** Apakah guru ini memiliki penugasan aktif terhadap siswa tersebut. */
    public function teachesStudent(int $studentProfileId): bool
    {
        return StudentTeacherAssignment::query()
            ->where('teacher_id', $this->id)
            ->where('student_profile_id', $studentProfileId)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * ID profil siswa yang "dimiliki" pengguna: anak (orang tua), diri sendiri (siswa),
     * atau siswa yang ditugaskan (guru).
     *
     * @return array<int>
     */
    public function relatedStudentIds(): array
    {
        return match (true) {
            $this->isParent() => $this->children()->pluck('id')->all(),
            $this->isStudent() => array_filter([$this->studentProfile?->id]),
            $this->isTeacher() => StudentTeacherAssignment::query()
                ->where('teacher_id', $this->id)->where('is_active', true)
                ->pluck('student_profile_id')->all(),
            default => [],
        };
    }

    public function scopeWithRole(Builder $query, string $slug): Builder
    {
        return $query->whereHas('role', fn (Builder $q) => $q->where('slug', $slug));
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
}
