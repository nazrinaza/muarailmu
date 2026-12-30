<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class ArticlePolicy extends StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->writesArticles();
    }

    public function create(User $user): bool
    {
        return $user->writesArticles();
    }

    /** Selepas diluluskan, editor perlu menariknya balik dahulu supaya perubahan disemak semula. */
    public function update(User $user, Model $model): bool
    {
        return $user->isOwner() || ($user->writesArticles() && $model->status !== ArticleStatus::Lulus);
    }

    /** Penulis tidak meluluskan artikel sendiri. Pemilik dikecualikan. */
    public function approve(User $user, Model $model): bool
    {
        return $user->isOwner()
            || ($user->writesArticles() && $model->status === ArticleStatus::Semakan && $model->created_by !== $user->id);
    }

    public function sendBack(User $user, Model $model): bool
    {
        return $user->writesArticles() && $model->status !== ArticleStatus::Draf;
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->writesArticles() && $model->status === ArticleStatus::Draf;
    }
}
