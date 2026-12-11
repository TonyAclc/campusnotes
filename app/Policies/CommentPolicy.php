<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /**
     * Authors edit their own comments, unless an administrator has hidden them.
     */
    public function update(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id && ! $comment->isHidden();
    }

    /**
     * Authors delete their own comments; administrators can delete any comment.
     */
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $user->isAdmin();
    }

    /**
     * Hiding and restoring comments is an administrator action.
     */
    public function moderate(User $user, Comment $comment): bool
    {
        return $user->isAdmin();
    }
}
