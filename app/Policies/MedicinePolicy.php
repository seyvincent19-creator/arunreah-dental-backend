<?php

namespace App\Policies;

use App\Models\Medicine;
use App\Models\Role;
use App\Models\User;

class MedicinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::PHARMACIST, Role::DOCTOR);
    }

    public function view(User $user, Medicine $medicine): bool
    {
        return $user->hasRole(Role::ADMIN, Role::PHARMACIST, Role::DOCTOR);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN);
    }

    public function update(User $user, Medicine $medicine): bool
    {
        return $user->hasRole(Role::ADMIN);
    }

    public function delete(User $user, Medicine $medicine): bool
    {
        return $user->hasRole(Role::ADMIN);
    }
}
