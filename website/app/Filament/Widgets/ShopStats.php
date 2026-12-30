<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Support\Ringgit;
use App\Models\Book;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()->managesShop();
    }

    protected function getStats(): array
    {
        $sales = fn ($since) => Ringgit::format((int) Order::whereIn('status', OrderStatus::paid())->where('paid_at', '>=', $since)->sum('total_sen'));
        $review = Order::where('status', OrderStatus::PerluSemakan)->count();

        return [
            Stat::make('Jualan hari ini', $sales(today())),
            Stat::make('Jualan bulan ini', $sales(now()->startOfMonth())),
            Stat::make('Perlu dihantar', Order::whereIn('status', [OrderStatus::Dibayar, OrderStatus::Diproses])->count()),
            Stat::make('Perlu semakan', $review)->color($review ? 'warning' : 'gray')->description($review ? 'Bayaran diterima tetapi tidak sepadan' : 'Tiada'),
            Stat::make('Kitab stok rendah', Book::published()->whereRaw('stock - stock_reserved <= ?', [config('shop.low_stock')])->count()),
        ];
    }
}
