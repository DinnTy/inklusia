<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningFormat extends Model
{
    public const TEXT = 'text';

    public const PDF = 'pdf';

    public const IMAGE = 'image';

    public const AUDIO = 'audio';

    public const VIDEO = 'video';

    public const INTERACTIVE = 'interactive';

    /** Format yang berupa isi materi (dapat diunggah/ditulis guru). */
    public const CONTENT_CODES = ['text', 'pdf', 'image', 'audio', 'video'];

    protected $fillable = ['code', 'name', 'icon'];

    public function scopeContent($query)
    {
        return $query->whereIn('code', self::CONTENT_CODES);
    }

    public static function idFor(string $code): ?int
    {
        return static::query()->where('code', $code)->value('id');
    }
}
