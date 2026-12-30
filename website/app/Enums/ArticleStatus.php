<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ArticleStatus: string implements HasColor, HasLabel
{
    case Draf = 'draf';
    case Semakan = 'semakan';
    case Lulus = 'lulus';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Semakan => 'Menunggu semakan',
            self::Lulus => 'Diluluskan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Semakan => 'warning',
            self::Lulus => 'success',
        };
    }
}
