<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\User;

class JobPolicy
{
    /**
     * Super admins can perform any action on any job.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view the job.
     */
    public function view(User $user, Job $job): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $job->engineer_id === $engineer->id 
            || $job->declined_by_engineer_id === $engineer->id;
    }

    /**
     * Determine whether the user can update the job.
     */
    public function update(User $user, Job $job): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $job->engineer_id === $engineer->id;
    }

    /**
     * Determine whether the engineer can accept the dispatch offer.
     */
    public function accept(User $user, Job $job): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $job->engineer_id === $engineer->id && $job->status === 'new';
    }

    /**
     * Determine whether the engineer can decline the dispatch offer.
     */
    public function decline(User $user, Job $job): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $job->engineer_id === $engineer->id && $job->status === 'new';
    }

    /**
     * Determine whether the engineer can start the job.
     */
    public function start(User $user, Job $job): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $job->engineer_id === $engineer->id && in_array($job->status, ['accepted', 'new'], true);
    }

    /**
     * Determine whether the engineer can complete the job.
     */
    public function complete(User $user, Job $job): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $job->engineer_id === $engineer->id && in_array($job->status, ['in_progress', 'accepted', 'new'], true);
    }
}
