<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Article extends Model
{
    use Audited;

    public array $audited = ['title', 'status', 'reviewer_id', 'published_at'];

    protected $attributes = ['status' => 'draf', 'body' => '[]'];

    protected $fillable = [
        'title', 'slug', 'author', 'category', 'excerpt', 'cover_path', 'body', 'references', 'book_id', 'event_id',
        'created_by', 'reviewer_id', 'status', 'review_note', 'published_at',
    ];

    protected function casts(): array
    {
        return ['status' => ArticleStatus::class, 'body' => 'array', 'references' => 'array', 'published_at' => 'datetime'];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', ArticleStatus::Lulus)->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === ArticleStatus::Lulus && $this->published_at?->isPast();
    }

    public function hasArabic(): bool
    {
        return collect($this->body)->contains('type', 'dalil');
    }

    public function minutes(): int
    {
        $text = collect($this->body)->map(fn (array $block) => $block['data']['html'] ?? $block['data']['translation'] ?? '')->implode(' ');

        return max(1, (int) ceil(count(preg_split('/\s+/', strip_tags($text), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }
}
