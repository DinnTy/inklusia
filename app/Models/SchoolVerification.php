<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @deprecated Bagian dari fitur peta sekolah yang sudah dihapus. Tabel dibiarkan agar data lama tidak hilang;
 *             tidak lagi dipakai aplikasi. Lihat docs/REDESIGN.md.
 */
class SchoolVerification extends Model
{
    protected $fillable = ['school_id', 'admin_id', 'status', 'notes', 'source'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
