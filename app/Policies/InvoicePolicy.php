<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\Role;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->hasRole(Role::ADMIN);
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $user->hasRole(Role::ADMIN, Role::RECEPTIONIST);
    }
}
