<?php

namespace App\Support;

use Illuminate\Support\Facades\Blade;

/**
 * Helper ilustrasi & warna "Langit Ceria".
 *
 * - TONES: daftar tone pastel yang tersedia di resources/css/app.css (.tone-*).
 * - toneFor(): tone stabil berdasarkan teks (judul, nama, slug) agar warna kartu konsisten.
 * - nextTone(): tone bergiliran untuk elemen berurutan (mis. kartu statistik).
 * - render(): merender ilustrasi SVG inline dari komponen <x-illus>.
 */
class Illustration
{
    public const TONES = ['sky', 'sun', 'mint', 'pink', 'lilac', 'peach'];

    private static int $cursor = 0;

    public static function toneFor(?string $seed): string
    {
        $seed = (string) $seed;
        if ($seed === '') {
            return self::TONES[0];
        }

        return self::TONES[crc32($seed) % count(self::TONES)];
    }

    public static function nextTone(): string
    {
        return self::TONES[self::$cursor++ % count(self::TONES)];
    }

    public static function resetCursor(): void
    {
        self::$cursor = 0;
    }

    /**
     * @param  string  $name  nama ilustrasi pada komponen <x-illus> (mascot, cloud, reader, ...)
     * @param  string|null  $label  bila diisi, SVG diberi role="img" + aria-label; bila null, dekoratif (aria-hidden)
     */
    public static function render(string $name, string $class = '', ?string $label = null, string $style = ''): string
    {
        $attributes = array_filter([
            'class' => $class,
            'style' => $style,
            'aria-label' => $label,
            'aria-hidden' => $label ? 'false' : 'true',
        ], fn ($v) => $v !== null && $v !== '');

        try {
            return Blade::render('<x-illus :name="$name" :attributes="$attrs" />', [
                'name' => $name,
                'attrs' => new \Illuminate\View\ComponentAttributeBag($attributes),
            ]);
        } catch (\Throwable $e) {
            // Ilustrasi bersifat dekoratif: jangan sampai menggagalkan halaman (termasuk halaman error).
            report($e);

            return '';
        }
    }
}
