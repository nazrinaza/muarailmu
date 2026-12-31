<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\OrderStatus;
use App\Enums\Region;
use App\Models\Concerns\Audited;
use App\Support\ReferenceNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\URL;

class Order extends Model implements Payable
{
    use Audited;

    public array $audited = ['status', 'courier', 'tracking_number', 'staff_note'];

    protected $fillable = [
        'number', 'contact_id', 'buyer_name', 'buyer_email', 'buyer_phone', 'delivery_method',
        'address_line1', 'address_line2', 'postcode', 'city', 'state', 'region', 'subtotal_sen',
        'shipping_sen', 'total_sen', 'status', 'stock_state', 'expires_at', 'paid_at', 'courier',
        'tracking_number', 'staff_note',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'region' => Region::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function payer(): array
    {
        return ['name' => $this->buyer_name, 'email' => $this->buyer_email, 'phone' => $this->buyer_phone];
    }

    public function paymentDescription(): string
    {
        return "Bayaran pesanan {$this->number}";
    }

    public function canBePaid(): bool
    {
        return $this->status === OrderStatus::MenungguBayaran && $this->expires_at->isFuture();
    }

    public function publicUrl(bool $unfinished = false): string
    {
        return URL::signedRoute('orders.show', ['order' => $this] + ($unfinished ? ['bayaran' => 'belum'] : []));
    }

    public function hasReceipt(): bool
    {
        return $this->paid_at !== null && in_array($this->status, OrderStatus::paid(), true);
    }

    public function receiptLines(): array
    {
        return [
            ...$this->items->map(fn (OrderItem $item) => [$item->title, $item->quantity, $item->unit_price_sen * $item->quantity])->all(),
            ...($this->shipping_sen ? [['Pos', null, $this->shipping_sen]] : []),
        ];
    }

    public function receiptUrl(): string
    {
        return URL::signedRoute('orders.receipt', $this);
    }

    public static function newNumber(): string
    {
        return ReferenceNumber::make('MI');
    }
}
