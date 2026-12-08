<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /**
     * Determine whether the user can create comments.
     */
    public function create(User $user): bool
    {
        return $user->isActive();
    }

    /**
     * Determine whether the user can update the comment.
     */
    public function update(User $user, Comment $comment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isActive() && $user->id === $comment->user_id;
    }

    /**
     * Determine whether the user can delete the comment.
     */
    public function delete(User $user, Comment $comment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isActive() && $user->id === $comment->user_id;
    }

    /**
     * Determine whether the user can report the comment for moderation.
     */
    public function report(User $user, Comment $comment): bool
    {
        return $user->isActive() && $user->id !== $comment->user_id;
    }
}
