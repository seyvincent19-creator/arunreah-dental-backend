<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\Role;
use App\Models\User;

class PrescriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::DOCTOR, Role::PHARMACIST);
    }

    public function view(User $user, Prescription $prescription): bool
    {
        return $user->hasRole(Role::ADMIN, Role::DOCTOR, Role::PHARMACIST);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::DOCTOR);
    }

    public function update(User $user, Prescription $prescription): bool
    {
        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        return $user->hasRole(Role::DOCTOR) && $user->doctor && $user->doctor->id === $prescription->doctor_id;
    }

    public function delete(User $user, Prescription $prescription): bool
    {
        return $user->hasRole(Role::ADMIN);
    }

    public function dispense(User $user, Prescription $prescription): bool
    {
        return $user->hasRole(Role::ADMIN, Role::PHARMACIST);
    }
}
