<?php

namespace App\Policies;

use App\Models\QuizAttempt;
use App\Models\User;

class QuizAttemptPolicy
{
    /** Mengerjakan: hanya pemilik percobaan. */
    public function work(User $user, QuizAttempt $attempt): bool
    {
        return $user->isStudent() && $user->studentProfile?->id === $attempt->student_profile_id;
    }

    /** Melihat hasil: pemilik, atau orang tua/guru yang berhak melihat progres siswa tersebut. */
    public function view(User $user, QuizAttempt $attempt): bool
    {
        if ($this->work($user, $attempt)) {
            return true;
        }
        $student = $attempt->student;

        return $student && $student->parent_id === $user->id
            || ($student && $user->isTeacher() && $user->teachesStudent($student->id))
            || ($user->isTeacher() && $attempt->quiz?->author_id === $user->id && $student && $user->teachesStudent($student->id));
    }
}
