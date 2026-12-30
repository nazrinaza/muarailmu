<?php

namespace App\Actions;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;
use DateTimeInterface;

/** Artikel hanya terbit melalui kelas ini. Kebenaran ditentukan oleh ArticlePolicy. */
final class ReviewArticle
{
    public function submit(Article $article): void
    {
        $article->update(['status' => ArticleStatus::Semakan, 'review_note' => null]);
    }

    public function approve(Article $article, User $reviewer, ?DateTimeInterface $publishAt = null): void
    {
        $article->update([
            'status' => ArticleStatus::Lulus, 'reviewer_id' => $reviewer->id, 'review_note' => null, 'published_at' => $publishAt ?? now(),
        ]);
    }

    /** Kembali kepada draf, dan hilang daripada laman jika sudah terbit. */
    public function sendBack(Article $article, ?string $note): void
    {
        $article->update(['status' => ArticleStatus::Draf, 'reviewer_id' => null, 'review_note' => $note, 'published_at' => null]);
    }
}
