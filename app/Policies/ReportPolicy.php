<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class ReportPolicy
{
    /**
     * Report types a doctor is allowed to view — scoped to their own clinical work,
     * not administrative/financial/inventory reports.
     */
    private const DOCTOR_ALLOWED_TYPES = ['appointments', 'treatments', 'prescriptions'];

    public function view(User $user, string $type): bool
    {
        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        if ($user->hasRole(Role::DOCTOR)) {
            return in_array($type, self::DOCTOR_ALLOWED_TYPES, true);
        }

        return false;
    }
}
