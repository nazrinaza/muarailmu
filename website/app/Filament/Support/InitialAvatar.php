<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Lalai Filament menghantar nama staf ke ui-avatars.com. Ini dilukis sendiri. */
final class InitialAvatar implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $initial = e(mb_strtoupper(mb_substr(Filament::getNameForDefaultAvatar($record), 0, 1)));

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#1F374F"/>'
            ."<text x=\"32\" y=\"43\" text-anchor=\"middle\" font-family=\"sans-serif\" font-size=\"30\" fill=\"#F7E7B6\">{$initial}</text></svg>"
        );
    }
}
