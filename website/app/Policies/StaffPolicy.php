<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Lalai: urusan kedai untuk Pemilik dan Pengurus kedai. Tiada sesiapa boleh memadam. */
abstract class StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesShop();
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->managesShop();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->managesShop();
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }
}
