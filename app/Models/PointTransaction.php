<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PointTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['student_profile_id', 'points', 'reason', 'source_type', 'source_id', 'created_at'];

    protected $casts = ['points' => 'integer', 'created_at' => 'datetime'];

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
