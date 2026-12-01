<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialFormat extends Model
{
    protected $fillable = [
        'learning_material_id', 'learning_format_id', 'file_path', 'original_name', 'mime_type',
        'file_size', 'external_url', 'caption_path', 'alt_text', 'transcript',
    ];

    protected $casts = [
        'learning_material_id' => 'integer',
        'learning_format_id' => 'integer',
    ];

    protected $with = ['format'];

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function format(): BelongsTo
    {
        return $this->belongsTo(LearningFormat::class, 'learning_format_id');
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    /**
     * URL embed YouTube (mode privasi) bila tautan video berasal dari YouTube.
     */
    public function embedUrl(): ?string
    {
        if (! $this->external_url) {
            return null;
        }

        $pattern = '~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~';
        if (preg_match($pattern, $this->external_url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?cc_load_policy=1';
        }

        return null;
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes <= 0) {
            return '';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));

        return round($bytes / (1024 ** $i), 1).' '.$units[$i];
    }
}
