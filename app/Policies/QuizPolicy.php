<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    public function view(User $user, Quiz $quiz): bool
    {
        return Quiz::query()->visibleTo($user)->whereKey($quiz->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isTeacher() || $user->isAdmin();
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $quiz->author_id === $user->id);
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $this->update($user, $quiz);
    }

    /** Hanya akun siswa yang dapat mengerjakan latihan (bukan orang tua/guru atas nama siswa). */
    public function attempt(User $user, Quiz $quiz): bool
    {
        return $user->isStudent() && $user->studentProfile && $quiz->is_published && $this->view($user, $quiz);
    }
}
