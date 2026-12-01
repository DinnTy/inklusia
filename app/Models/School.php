<?php

namespace App\Models;

use App\Support\EducationLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Sekolah sebagai data afiliasi guru & siswa.
 * Kolom koordinat/verifikasi lama tetap ada di tabel namun tidak dipakai lagi oleh aplikasi.
 */
class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'npsn', 'education_level', 'ownership', 'address', 'district', 'city',
        'province', 'postal_code', 'latitude', 'longitude', 'phone', 'email', 'website',
        'description', 'accessibility_notes', 'verification_status', 'verified_at',
        'verified_by', 'created_by',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (School $school) {
            if (blank($school->slug) || $school->isDirty('name')) {
                $school->slug = static::uniqueSlug($school->name, $school->id);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'sekolah';
        $slug = $base;
        $i = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(SchoolVerification::class)->latest();
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(TeacherProfile::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('verification_status', 'verified');
    }

    /**
     * Filter direktori sekolah.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(function (Builder $w) use ($term) {
                $w->where('name', 'like', "%{$term}%")
                    ->orWhere('npsn', $term)
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhere('district', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhere('province', 'like', "%{$term}%");
            }))
            ->when($filters['province'] ?? null, fn (Builder $q, $v) => $q->where('province', $v))
            ->when($filters['city'] ?? null, fn (Builder $q, $v) => $q->where('city', $v))
            ->when($filters['level'] ?? null, fn (Builder $q, $v) => $q->where('education_level', $v))
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('verification_status', $v));
    }

    public function levelLabel(): string
    {
        return EducationLevel::label($this->education_level);
    }

    public function statusLabel(): string
    {
        return match ($this->verification_status) {
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default => 'Menunggu verifikasi',
        };
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'verified';
    }
}
