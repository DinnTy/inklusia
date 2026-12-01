<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetencyMastery extends Model
{
    public const MASTERED = 80;

    public const DEVELOPING = 50;

    /**
     * Bukti minimal (latihan berkompetensi + catatan guru) sebelum sistem menyimpulkan tahap penguasaan.
     * Satu hasil kuis saja tidak cukup untuk menyimpulkan apa pun tentang kemampuan siswa.
     */
    public const MIN_EVIDENCE = 2;

    protected $table = 'competency_mastery';

    protected $fillable = ['student_profile_id', 'competency_id', 'mastery', 'evidence_count', 'last_practiced_at'];

    protected $casts = [
        'mastery' => 'integer',
        'evidence_count' => 'integer',
        'last_practiced_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    /** Label positif tanpa nilai "gagal". */
    public static function stageFor(int $mastery, ?int $evidence = null): array
    {
        return match (true) {
            $evidence !== null && $evidence < self::MIN_EVIDENCE => ['early', 'Bukti masih sedikit', 'lilac'],
            $mastery >= self::MASTERED => ['mastered', 'Sudah dikuasai', 'mint'],
            $mastery >= self::DEVELOPING => ['developing', 'Sedang berkembang', 'sky'],
            default => ['practicing', 'Masih berlatih', 'sun'],
        };
    }

    public function stage(): array
    {
        return self::stageFor($this->mastery, $this->evidence_count);
    }

    public function hasEnoughEvidence(): bool
    {
        return $this->evidence_count >= self::MIN_EVIDENCE;
    }
}
