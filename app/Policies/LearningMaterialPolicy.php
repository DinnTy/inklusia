<?php

namespace App\Policies;

use App\Models\LearningMaterial;
use App\Models\User;

class LearningMaterialPolicy
{
    public function view(User $user, LearningMaterial $material): bool
    {
        if ($user->isAdmin() || $material->author_id === $user->id) {
            return true;
        }

        if (! $material->is_published) {
            return false;
        }

        if ($material->visibility === 'public') {
            return true;
        }

        // Materi khusus: hanya siswa yang ditugaskan, orang tuanya, atau guru yang menugaskan siswa tsb.
        $ids = $user->relatedStudentIds();

        return $ids && $material->students()->whereIn('student_profiles.id', $ids)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole('teacher', 'admin');
    }

    public function update(User $user, LearningMaterial $material): bool
    {
        if ($user->isAdmin()) {
            // Admin mengelola materi publik & materi buatannya sendiri.
            return $material->visibility === 'public' || $material->author_id === $user->id;
        }

        return $user->isTeacher() && $material->author_id === $user->id;
    }

    public function delete(User $user, LearningMaterial $material): bool
    {
        return $this->update($user, $material);
    }
}
