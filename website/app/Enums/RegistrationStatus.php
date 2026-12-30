<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RegistrationStatus: string implements HasColor, HasLabel
{
    case MenungguBayaran = 'menunggu_bayaran';
    case Disahkan = 'disahkan';
    case SenaraiMenunggu = 'senarai_menunggu';
    case PerluSemakan = 'perlu_semakan';
    case Dibatalkan = 'dibatalkan';
    case Luput = 'luput';
    case Dipulangkan = 'dipulangkan';

    public function getLabel(): string
    {
        return match ($this) {
            self::MenungguBayaran => 'Menunggu bayaran',
            self::Disahkan => 'Disahkan',
            self::SenaraiMenunggu => 'Senarai menunggu',
            self::PerluSemakan => 'Perlu semakan',
            self::Dibatalkan => 'Dibatalkan',
            self::Luput => 'Luput',
            self::Dipulangkan => 'Dipulangkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MenungguBayaran => 'gray',
            self::Disahkan => 'success',
            self::SenaraiMenunggu => 'info',
            self::PerluSemakan => 'warning',
            self::Dibatalkan, self::Luput, self::Dipulangkan => 'danger',
        };
    }

    /** @return list<self> Status yang mengambil satu tempat duduk. */
    public static function seated(): array
    {
        return [self::MenungguBayaran, self::Disahkan, self::PerluSemakan];
    }

    /** @return list<self> Orang ini sudah ada pendaftaran, jadi tidak boleh mendaftar sekali lagi. */
    public static function active(): array
    {
        return [...self::seated(), self::SenaraiMenunggu];
    }
}
