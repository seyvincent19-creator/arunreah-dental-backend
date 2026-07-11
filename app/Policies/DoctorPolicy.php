<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;

class DoctorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST, Role::DOCTOR);
    }

    public function view(User $user, Doctor $doctor): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST, Role::DOCTOR);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN);
    }

    public function update(User $user, Doctor $doctor): bool
    {
        return $user->hasRole(Role::ADMIN);
    }

    public function delete(User $user, Doctor $doctor): bool
    {
        return $user->hasRole(Role::ADMIN);
    }
}
