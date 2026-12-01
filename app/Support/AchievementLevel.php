<?php

namespace App\Support;

/**
 * Skala capaian perkembangan individual (bukan peringkat antarsiswa).
 */
final class AchievementLevel
{
    public const OPTIONS = [
        1 => 'Mulai berkembang',
        2 => 'Sedang berkembang',
        3 => 'Berkembang sesuai harapan',
        4 => 'Berkembang sangat baik',
    ];

    public static function label(?int $level): string
    {
        return self::OPTIONS[$level] ?? '-';
    }
}
