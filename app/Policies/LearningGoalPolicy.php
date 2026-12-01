<?php

namespace App\Policies;

use App\Models\LearningGoal;
use App\Models\StudentProfile;
use App\Models\User;

/**
 * Target belajar dapat dibuat oleh orang tua, guru yang ditugaskan, atau siswa sendiri.
 */
class LearningGoalPolicy
{
    public function createFor(User $user, StudentProfile $student): bool
    {
        return $student->parent_id === $user->id
            || $student->user_id === $user->id
            || ($user->isTeacher() && $user->teachesStudent($student->id));
    }

    public function update(User $user, LearningGoal $goal): bool
    {
        $student = $goal->student;
        if (! $student) {
            return false;
        }
        if ($student->parent_id === $user->id || ($user->isTeacher() && $user->teachesStudent($student->id))) {
            return true;
        }

        // Siswa hanya mengubah target yang ia buat sendiri.
        return $student->user_id === $user->id && $goal->created_by === $user->id;
    }

    public function delete(User $user, LearningGoal $goal): bool
    {
        return $this->update($user, $goal);
    }
}
