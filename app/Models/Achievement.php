<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    protected $fillable = ['code', 'name', 'description', 'icon', 'criteria_type', 'criteria_value', 'points'];

    protected $casts = ['criteria_value' => 'integer', 'points' => 'integer'];
}
