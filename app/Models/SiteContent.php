<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class SiteContent extends Model
{
    protected $fillable = ['key', 'label', 'title', 'body', 'is_active', 'updated_by'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return Collection<string, SiteContent> */
    public static function activeByKey(): Collection
    {
        return static::query()->where('is_active', true)->get()->keyBy('key');
    }
}
