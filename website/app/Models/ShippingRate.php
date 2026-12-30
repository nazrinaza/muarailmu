<?php

namespace App\Models;

use App\Enums\Region;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    use Audited;

    public array $audited = ['region', 'max_weight_g', 'price_sen'];

    protected $fillable = ['region', 'max_weight_g', 'price_sen'];

    protected function casts(): array
    {
        return ['region' => Region::class];
    }
}
