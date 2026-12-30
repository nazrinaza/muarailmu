<?php

namespace App\Services;

use App\Enums\Region;
use App\Models\ShippingRate;

final class ShippingCalculator
{
    /** Kos pos dalam sen, atau null jika tiada kadar untuk berat ini. */
    public function quote(Region $region, int $weightGrams, int $subtotalSen): ?int
    {
        $rate = ShippingRate::where('region', $region)
            ->where('max_weight_g', '>=', $weightGrams)
            ->orderBy('max_weight_g')
            ->value('price_sen');

        if ($rate === null) {
            return null;
        }

        return $this->isFree($region, $subtotalSen) ? 0 : $rate;
    }

    /** Polisi kedai: tiada pos percuma. Ubah di sini jika polisi berubah. */
    private function isFree(Region $region, int $subtotalSen): bool
    {
        return false;
    }
}
