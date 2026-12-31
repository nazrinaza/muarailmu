<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterDelivery extends Model
{
    public $timestamps = false;

    protected $fillable = ['contact_id', 'status', 'attempts', 'attempted_at', 'error'];

    protected function casts(): array
    {
        return ['status' => DeliveryStatus::class, 'attempted_at' => 'datetime'];
    }

    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}
