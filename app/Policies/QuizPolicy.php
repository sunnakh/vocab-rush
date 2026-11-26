<?php

namespace App\Policies;

use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\User;

/**
 * The PRD lifecycle table: only drafts are editable or deletable; published quizzes are immutable.
 */
class QuizPolicy
{
    public function manage(User $user, Quiz $quiz): bool
    {
        return $quiz->isCreatedBy($user);
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $quiz->isCreatedBy($user) && $quiz->status === QuizStatus::Draft;
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $this->update($user, $quiz);
    }

    public function publish(User $user, Quiz $quiz): bool
    {
        return $quiz->isCreatedBy($user) && $quiz->status !== QuizStatus::Published;
    }

    public function unpublish(User $user, Quiz $quiz): bool
    {
        return $quiz->isCreatedBy($user) && $quiz->status === QuizStatus::Published;
    }

    public function duplicate(User $user, Quiz $quiz): bool
    {
        return $quiz->isCreatedBy($user) && $quiz->status !== QuizStatus::Draft;
    }
}
