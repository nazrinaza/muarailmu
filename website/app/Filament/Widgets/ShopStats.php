<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Support\Ringgit;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class ShopStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()->managesShop();
    }

    protected function getStats(): array
    {
        $paid = fn ($from, $to = null): Builder => Order::whereIn('status', OrderStatus::paid())->whereBetween('paid_at', [$from, $to ?? now()]);
        $month = now()->startOfMonth();
        $count = $paid($month)->count();
        $sum = (int) $paid($month)->sum('total_sen');
        // Tarikh yang sama bulan lepas, supaya 5 hari tidak dibandingkan dengan sebulan penuh.
        $before = (int) $paid($month->copy()->subMonth(), now()->subMonthNoOverflow())->sum('total_sen');

        return [
            Stat::make('Jualan hari ini', Ringgit::format((int) $paid(today())->sum('total_sen')))->description($paid(today())->count().' pesanan'),
            Stat::make('Jualan bulan ini', Ringgit::format($sum))->description('Tempoh sama bulan lepas: '.Ringgit::format($before)),
            Stat::make('Pesanan bulan ini', $count)->description($count ? 'Purata '.Ringgit::format(intdiv($sum, $count)).' setiap pesanan' : 'Belum ada pesanan dibayar'),
        ];
    }
}
