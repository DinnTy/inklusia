<?php

namespace App\Policies;

use App\Models\StudentProfile;
use App\Models\User;

class StudentProfilePolicy
{
    public function view(User $user, StudentProfile $student): bool
    {
        return $student->parent_id === $user->id
            || $student->user_id === $user->id
            || ($user->isTeacher() && $user->teachesStudent($student->id));
    }

    public function create(User $user): bool
    {
        return $user->isParent();
    }

    /** Hanya orang tua yang bertanggung jawab yang dapat mengubah profil & persetujuan data. */
    public function update(User $user, StudentProfile $student): bool
    {
        return $user->isParent() && $student->parent_id === $user->id;
    }

    public function delete(User $user, StudentProfile $student): bool
    {
        return $this->update($user, $student);
    }

    /** Preferensi & kebutuhan dukungan hanya untuk guru yang ditugaskan dan sudah diizinkan orang tua. */
    public function viewPreferences(User $user, StudentProfile $student): bool
    {
        if ($student->parent_id === $user->id) {
            return true;
        }

        return $user->isTeacher()
            && $user->teachesStudent($student->id)
            && $student->share_preferences_with_teacher;
    }

    public function viewProgress(User $user, StudentProfile $student): bool
    {
        if ($student->parent_id === $user->id) {
            return true;
        }
        if ($user->isTeacher() && $user->teachesStudent($student->id)) {
            return true;
        }

        return $student->user_id === $user->id && $student->share_progress_with_student;
    }

    public function writeProgress(User $user, StudentProfile $student): bool
    {
        return $user->isTeacher() && $user->teachesStudent($student->id);
    }
}
