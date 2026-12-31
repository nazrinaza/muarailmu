<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum NewsletterStatus: string implements HasColor, HasLabel
{
    case Draf = 'draf';
    case Menghantar = 'menghantar';
    case Dihentikan = 'dihentikan';
    case Selesai = 'selesai';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Menghantar => 'Sedang dihantar',
            self::Dihentikan => 'Dihentikan',
            self::Selesai => 'Selesai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Menghantar => 'warning',
            self::Dihentikan => 'danger',
            self::Selesai => 'success',
        };
    }
}
