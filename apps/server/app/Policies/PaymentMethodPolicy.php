<?php

namespace App\Policies;

use App\Models\PaymentMethod;
use App\Models\User;

class PaymentMethodPolicy
{
    /**
     * Super admins can view or manage payment methods.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view the payment method.
     */
    public function view(User $user, PaymentMethod $paymentMethod): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $paymentMethod->engineer_id === $engineer->id;
    }

    /**
     * Determine whether the user can delete the payment method.
     */
    public function delete(User $user, PaymentMethod $paymentMethod): bool
    {
        $engineer = $user->engineer;

        if (!$engineer) {
            return false;
        }

        return $paymentMethod->engineer_id === $engineer->id;
    }
}
