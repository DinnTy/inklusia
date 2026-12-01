<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @deprecated Bagian dari fitur peta sekolah yang sudah dihapus. Tabel dibiarkan agar data lama tidak hilang;
 *             tidak lagi dipakai aplikasi. Lihat docs/REDESIGN.md.
 */
class Facility extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'description'];

    public function schools(): BelongsToMany
    {
        return $this->belongsToMany(School::class, 'school_facilities')->withPivot('notes')->withTimestamps();
    }
}
