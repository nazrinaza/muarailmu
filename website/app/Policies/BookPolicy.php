<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class BookPolicy extends StaffPolicy
{
    /** Padam lembut: pesanan lama masih merujuk kitab ini. */
    public function delete(User $user, Model $model): bool
    {
        return $user->isOwner() && $model->stock_reserved === 0;
    }
}
