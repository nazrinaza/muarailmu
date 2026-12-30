<?php

namespace App\Support;

final class ReferenceNumber
{
    /** Bahagian rawak, supaya jumlah jualan atau peserta tidak boleh diteka. */
    public static function make(string $prefix): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $code = implode('', array_map(fn () => $alphabet[random_int(0, 30)], range(1, 6)));

        return "{$prefix}-".now()->format('ymd').'-'.$code;
    }
}
