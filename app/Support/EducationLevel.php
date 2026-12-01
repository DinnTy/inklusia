<?php

namespace App\Support;

final class EducationLevel
{
    public const SCHOOL = [
        'paud' => 'PAUD / TK',
        'sd' => 'SD / MI',
        'smp' => 'SMP / MTs',
        'sma' => 'SMA / MA',
        'smk' => 'SMK',
        'slb' => 'SLB',
    ];

    public const MATERIAL = ['umum' => 'Umum (semua jenjang)'] + self::SCHOOL;

    /** Tingkat kesulitan materi & latihan — bertahap, bukan peringkat siswa. */
    public const DIFFICULTY = [1 => 'Dasar', 2 => 'Menengah', 3 => 'Lanjutan'];

    public static function difficultyLabel(?int $level): string
    {
        return self::DIFFICULTY[$level] ?? self::DIFFICULTY[1];
    }

    public static function label(?string $code): string
    {
        return self::MATERIAL[$code] ?? '-';
    }

    public static function schoolKeys(): array
    {
        return array_keys(self::SCHOOL);
    }

    public static function materialKeys(): array
    {
        return array_keys(self::MATERIAL);
    }
}
