<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case MenungguBayaran = 'menunggu_bayaran';
    case PerluSemakan = 'perlu_semakan';
    case Dibayar = 'dibayar';
    case Diproses = 'diproses';
    case Dihantar = 'dihantar';
    case Selesai = 'selesai';
    case Luput = 'luput';
    case Dipulangkan = 'dipulangkan';

    public function getLabel(): string
    {
        return match ($this) {
            self::MenungguBayaran => 'Menunggu bayaran',
            self::PerluSemakan => 'Perlu semakan',
            self::Dibayar => 'Dibayar',
            self::Diproses => 'Diproses',
            self::Dihantar => 'Dihantar',
            self::Selesai => 'Selesai',
            self::Luput => 'Luput',
            self::Dipulangkan => 'Dipulangkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MenungguBayaran => 'gray',
            self::PerluSemakan => 'warning',
            self::Dibayar, self::Selesai => 'success',
            self::Diproses, self::Dihantar => 'info',
            self::Luput, self::Dipulangkan => 'danger',
        };
    }

    /** @return list<self> */
    public static function paid(): array
    {
        return [self::Dibayar, self::Diproses, self::Dihantar, self::Selesai];
    }
}
