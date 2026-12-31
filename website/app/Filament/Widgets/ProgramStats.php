<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProgramStats extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()->managesEvents();
    }

    protected function getStats(): array
    {
        $next = Event::published()->upcoming()->whereNull('cancelled_at')->withSeats()->first();
        $month = Registration::where('status', RegistrationStatus::Disahkan)->where('created_at', '>=', now()->startOfMonth())->count();

        return [
            Stat::make('Program terdekat', $next ? $next->starts_at->translatedFormat('j M, g.i A') : 'Tiada')->description($next?->title),
            Stat::make('Peserta program terdekat', $next ? $next->seats_taken.($next->capacity ? " / {$next->capacity}" : '') : '0')->description('Termasuk yang belum selesai bayar'),
            Stat::make('Pendaftaran bulan ini', $month)->description('Disahkan'),
        ];
    }
}
