<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasLabel
{
    case Pemilik = 'pemilik';
    case PengurusKedai = 'pengurus_kedai';
    case Editor = 'editor';
    case Penyelaras = 'penyelaras';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pemilik => 'Pemilik',
            self::PengurusKedai => 'Pengurus kedai',
            self::Editor => 'Editor',
            self::Penyelaras => 'Penyelaras program',
        };
    }
}
