<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class ContactPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesShop() || $user->role === Role::Penyelaras;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }
}
