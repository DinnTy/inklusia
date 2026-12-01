<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SignLanguageVideo extends Model
{
    protected $fillable = [
        'learning_material_id',
        'language_type',
        'title',
        'video_path',
        'external_url',
        'caption_path',
        'transcript',
        'is_active',
    ];

    protected $casts = [
        'learning_material_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(
            LearningMaterial::class,
            'learning_material_id'
        );
    }

    public function getLanguageLabelAttribute(): string
    {
        return match ($this->language_type) {
            'bisindo' => 'BISINDO',
            'sibi' => 'SIBI',
            default => 'Bahasa Isyarat',
        };
    }
}
