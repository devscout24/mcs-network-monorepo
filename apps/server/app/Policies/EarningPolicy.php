<?php

namespace App\Policies;

use App\Models\Earning;
use App\Models\User;

class EarningPolicy
{
    /**
     * Super admins can view any earning records.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the engineer can view this earning.
     */
    public function view(User $user, Earning $earning): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $earning->engineer_id === $engineer->id;
    }
}
