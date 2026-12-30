<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    protected $fillable = ['reference', 'successful', 'amount_sen', 'payload'];

    protected function casts(): array
    {
        return ['successful' => 'boolean', 'payload' => 'array'];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }
}
