<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** "update" membenarkan kehadiran dan tindakan status. Peserta mendaftar melalui laman awam. */
final class RegistrationPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesEvents();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return $user->managesEvents();
    }
}
