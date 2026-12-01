<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessibilityPreference extends Model
{
    public const DEFAULTS = [
        'font_scale' => 100,
        'high_contrast' => false,
        'text_spacing' => 'normal',
        'readable_font' => false,
        'underline_links' => false,
        'reduce_motion' => false,
        'dyslexia_mode' => false,
        'reading_guide' => false,
        'tts_rate' => 100,
    ];

    protected $fillable = [
        'user_id', 'font_scale', 'high_contrast', 'text_spacing', 'readable_font',
        'underline_links', 'reduce_motion', 'dyslexia_mode', 'reading_guide', 'tts_rate',
    ];

    protected $casts = [
        'font_scale' => 'integer',
        'high_contrast' => 'boolean',
        'readable_font' => 'boolean',
        'underline_links' => 'boolean',
        'reduce_motion' => 'boolean',
        'dyslexia_mode' => 'boolean',
        'reading_guide' => 'boolean',
        'tts_rate' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Preferensi efektif (default bila belum diatur / tamu). */
    public static function settingsFor(?User $user): array
    {
        $pref = $user?->accessibilityPreference;

        return $pref ? array_merge(self::DEFAULTS, array_filter($pref->only(array_keys(self::DEFAULTS)), fn ($v) => $v !== null)) : self::DEFAULTS;
    }

    /** Kelas CSS untuk elemen <html>. */
    public static function htmlClasses(array $s): string
    {
        return implode(' ', array_filter([
            $s['high_contrast'] ? 'a11y-contrast' : null,
            $s['text_spacing'] === 'wide' ? 'a11y-spacing' : null,
            $s['readable_font'] ? 'a11y-readable' : null,
            $s['underline_links'] ? 'a11y-underline' : null,
            $s['reduce_motion'] ? 'a11y-reduce-motion' : null,
            ! empty($s['dyslexia_mode']) ? 'a11y-dyslexia' : null,
            ! empty($s['reading_guide']) ? 'a11y-guide' : null,
        ]));
    }
}
