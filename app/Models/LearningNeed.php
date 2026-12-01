<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Kebutuhan dukungan pembelajaran (bukan diagnosis medis).
 */
class LearningNeed extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'description'];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(StudentProfile::class, 'student_learning_needs')->withPivot('notes')->withTimestamps();
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(LearningMaterial::class, 'material_learning_needs')->withTimestamps();
    }
}
