<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EventType: string implements HasLabel
{
    case Kuliah = 'kuliah';
    case Kelas = 'kelas';
    case Komuniti = 'komuniti';

    public function getLabel(): string
    {
        return match ($this) {
            self::Kuliah => 'Kuliah umum',
            self::Kelas => 'Kelas pengajian',
            self::Komuniti => 'Program komuniti',
        };
    }
}
