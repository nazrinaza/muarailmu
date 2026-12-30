<?php

namespace App\Models;

use App\Enums\Region;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    use Audited, SoftDeletes;

    public array $audited = ['title', 'price_west_sen', 'price_east_sen', 'stock', 'published_at'];

    protected $fillable = [
        'title', 'title_ar', 'slug', 'isbn', 'author', 'category', 'synopsis', 'cover_path', 'pages',
        'weight_g', 'price_west_sen', 'price_east_sen', 'stock', 'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('published_at', '<=', now())
            ->whereNotNull('price_west_sen')
            ->whereNotNull('price_east_sen');
    }

    public function price(Region $region): int
    {
        return $region === Region::Timur ? $this->price_east_sen : $this->price_west_sen;
    }

    public function available(): int
    {
        return max(0, $this->stock - $this->stock_reserved);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }
}
