<?php

namespace App\Policies;

use App\Enums\NewsletterStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Editor menulis. Pemilik sahaja menghantar, kerana emel tidak boleh ditarik balik. */
final class NewsletterPolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->writesArticles();
    }

    public function create(User $user): bool
    {
        return $user->writesArticles();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->writesArticles() && $model->status === NewsletterStatus::Draf;
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    public function send(User $user, Model $model): bool
    {
        return $user->isOwner();
    }
}
