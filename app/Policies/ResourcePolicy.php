<?php

namespace App\Policies;

use App\Models\Resource;
use App\Models\User;

/**
 * Who may see and act on a shared note. See Resource for what each moderation status means.
 */
class ResourcePolicy
{
    /**
     * Published notes are open to every signed-in student; hidden ones only to the uploader and administrators.
     */
    public function view(User $user, Resource $resource): bool
    {
        return $resource->isPublished() || $this->owns($user, $resource) || $user->isAdmin();
    }

    /**
     * Previews and downloads follow the same rule as the detail page.
     */
    public function download(User $user, Resource $resource): bool
    {
        return $this->view($user, $resource);
    }

    /**
     * Only the uploader edits or replaces the file, and not once an administrator has removed the note.
     */
    public function update(User $user, Resource $resource): bool
    {
        return $this->owns($user, $resource) && $resource->status !== Resource::STATUS_REMOVED;
    }

    /**
     * The uploader can always delete their note; administrators can delete any note.
     */
    public function delete(User $user, Resource $resource): bool
    {
        return $this->owns($user, $resource) || $user->isAdmin();
    }

    /**
     * Saving, commenting and reporting are only offered on published notes.
     */
    public function bookmark(User $user, Resource $resource): bool
    {
        return $resource->isPublished();
    }

    public function comment(User $user, Resource $resource): bool
    {
        return $resource->isPublished();
    }

    /**
     * Students rate other people's published notes, not their own.
     */
    public function rate(User $user, Resource $resource): bool
    {
        return $resource->isPublished() && ! $this->owns($user, $resource);
    }

    /**
     * Students report other people's published notes, not their own.
     */
    public function report(User $user, Resource $resource): bool
    {
        return $resource->isPublished() && ! $this->owns($user, $resource);
    }

    /**
     * Changing the moderation status is an administrator action.
     */
    public function moderate(User $user, Resource $resource): bool
    {
        return $user->isAdmin();
    }

    private function owns(User $user, Resource $resource): bool
    {
        return $resource->user_id === $user->id;
    }
}
