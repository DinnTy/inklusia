<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentProfile extends Model
{
    protected $fillable = ['user_id', 'address', 'city', 'preferred_contact'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
