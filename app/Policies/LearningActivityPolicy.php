<?php

namespace App\Policies;

use App\Models\LearningActivity;
use App\Models\User;

class LearningActivityPolicy
{
    public function view(User $user, LearningActivity $activity): bool
    {
        if ($activity->teacher_id === $user->id) {
            return true;
        }
        $ids = $user->relatedStudentIds();

        return ! $user->isTeacher() && $ids && $activity->students()->whereIn('student_profiles.id', $ids)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    public function update(User $user, LearningActivity $activity): bool
    {
        return $user->isTeacher() && $activity->teacher_id === $user->id;
    }

    public function delete(User $user, LearningActivity $activity): bool
    {
        return $this->update($user, $activity);
    }

    public function submit(User $user, LearningActivity $activity): bool
    {
        $student = $user->studentProfile;

        return $user->isStudent() && $student && $activity->students()->whereKey($student->id)->exists();
    }
}
