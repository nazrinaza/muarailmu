<?php

namespace App\Support;

final class Phone
{
    /** "012-345 6789" menjadi "+60123456789". Padanan pelanggan bergantung pada format ini. */
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $input);

        return match (true) {
            $digits === '' => null,
            str_starts_with($digits, '60') => "+{$digits}",
            default => '+60'.ltrim($digits, '0'),
        };
    }
}
