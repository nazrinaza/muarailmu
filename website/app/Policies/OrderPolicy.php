<?php

namespace App\Policies;

use App\Models\User;

/** "update" membenarkan tindakan status. Tiada borang sunting untuk pesanan. */
final class OrderPolicy extends StaffPolicy
{
    public function create(User $user): bool
    {
        return false;
    }
}
