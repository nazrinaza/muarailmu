<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Region: string implements HasLabel
{
    case Barat = 'barat';
    case Timur = 'timur';

    public const STATES = [
        'Johor', 'Kedah', 'Kelantan', 'Kuala Lumpur', 'Labuan', 'Melaka', 'Negeri Sembilan', 'Pahang',
        'Perak', 'Perlis', 'Pulau Pinang', 'Putrajaya', 'Sabah', 'Sarawak', 'Selangor', 'Terengganu',
    ];

    public static function fromState(?string $state): self
    {
        return in_array($state, ['Sabah', 'Sarawak', 'Labuan'], true) ? self::Timur : self::Barat;
    }

    public function getLabel(): string
    {
        return $this === self::Barat ? 'Semenanjung' : 'Sabah/Sarawak';
    }
}
