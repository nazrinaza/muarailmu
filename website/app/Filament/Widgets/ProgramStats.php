<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProgramStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()->managesEvents();
    }

    protected function getStats(): array
    {
        $next = Event::published()->upcoming()->whereNull('cancelled_at')->withSeats()->first();
        $review = Registration::where('status', RegistrationStatus::PerluSemakan)->count();

        return [
            Stat::make('Program terdekat', $next ? $next->starts_at->translatedFormat('j M, g.i A') : 'Tiada')->description($next?->title),
            Stat::make('Peserta program terdekat', $next ? $next->seats_taken.($next->capacity ? " / {$next->capacity}" : '') : '0'),
            Stat::make('Pendaftaran perlu semakan', $review)->color($review ? 'warning' : 'gray')->description($review ? 'Bayaran perlu disahkan atau dipulangkan' : 'Tiada'),
        ];
    }
}
