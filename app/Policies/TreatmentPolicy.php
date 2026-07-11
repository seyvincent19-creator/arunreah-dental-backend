<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\Treatment;
use App\Models\User;

class TreatmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::DOCTOR);
    }

    public function view(User $user, Treatment $treatment): bool
    {
        return $user->hasRole(Role::ADMIN, Role::DOCTOR);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::DOCTOR);
    }

    public function update(User $user, Treatment $treatment): bool
    {
        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        return $user->hasRole(Role::DOCTOR) && $user->doctor && $user->doctor->id === $treatment->doctor_id;
    }

    public function delete(User $user, Treatment $treatment): bool
    {
        return $user->hasRole(Role::ADMIN);
    }
}
