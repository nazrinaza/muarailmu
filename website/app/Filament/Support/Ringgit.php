<?php

namespace App\Filament\Support;

use App\Services\SecurePay;
use Filament\Forms\Components\TextInput;

/** Staf menaip RM35.00, pangkalan data menyimpan 3500 sen. */
final class Ringgit
{
    public static function input(string $name): TextInput
    {
        return TextInput::make($name)
            ->prefix('RM')
            ->inputMode('decimal')
            ->regex('/^\d{1,5}(\.\d{1,2})?$/')
            ->validationMessages(['regex' => 'Tulis jumlah seperti 35 atau 35.00.'])
            ->formatStateUsing(fn ($state) => $state === null ? null : SecurePay::toRinggit((int) $state))
            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : SecurePay::toSen((string) $state));
    }

    public static function format(?int $sen): string
    {
        return $sen === null ? 'Belum ada' : 'RM'.number_format($sen / 100, 2);
    }
}
