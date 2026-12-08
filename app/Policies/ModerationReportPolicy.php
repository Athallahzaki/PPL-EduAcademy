<?php

namespace App\Policies;

use App\Models\ModerationReport;
use App\Models\User;

class ModerationReportPolicy
{
    /**
     * Determine whether the user can view the moderation queue.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can inspect a specific moderation report.
     */
    public function view(User $user, ModerationReport $report): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can submit a moderation report.
     */
    public function create(User $user): bool
    {
        return $user->isActive();
    }

    /**
     * Determine whether the user can resolve or dismiss a report.
     */
    public function moderate(User $user, ModerationReport $report): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the reported content.
     */
    public function deleteContent(User $user, ModerationReport $report): bool
    {
        return $user->isAdmin();
    }
}
