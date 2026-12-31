<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        return 'Assalamualaikum, '.auth()->user()->name;
    }

    public function getSubheading(): string
    {
        return now()->translatedFormat('l, j F Y');
    }

    public function getColumns(): array
    {
        return ['default' => 1, 'lg' => 3];
    }
}
