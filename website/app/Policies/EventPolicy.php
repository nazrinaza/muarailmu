<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class EventPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesEvents();
    }

    public function create(User $user): bool
    {
        return $user->managesEvents();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->managesEvents();
    }

    /** Program yang pernah menerima pendaftaran dibatalkan, bukan dipadam. */
    public function delete(User $user, Model $model): bool
    {
        return $user->managesEvents() && ! $model->registrations()->exists();
    }
}
