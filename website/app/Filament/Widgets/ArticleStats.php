<?php

namespace App\Filament\Widgets;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Untuk editor. Pemilik melihat artikel yang menunggu dalam "Perlu tindakan". */
class ArticleStats extends StatsOverviewWidget
{
    protected static ?int $sort = 8;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()->writesArticles() && ! auth()->user()->isOwner();
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Draf', Article::where('status', ArticleStatus::Draf)->count()),
            Stat::make('Menunggu semakan', Article::where('status', ArticleStatus::Semakan)->count()),
            Stat::make('Sudah terbit', Article::published()->count()),
        ];
    }
}
