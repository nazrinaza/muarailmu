<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class UserPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->isOwner() && ! $user->is($model);
    }
}
