<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Role;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::DOCTOR, Role::RECEPTIONIST);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole(Role::DOCTOR)) {
            return $user->doctor && $user->doctor->id === $appointment->doctor_id;
        }

        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function changeStatus(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole(Role::DOCTOR)) {
            return $user->doctor && $user->doctor->id === $appointment->doctor_id;
        }

        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function checkIn(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->hasRole(Role::ADMIN);
    }
}
