<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\Region;
use App\Models\Contact;
use App\Models\Order;
use App\Services\Cart;
use App\Services\ShippingCalculator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PlaceOrder
{
    public function __construct(private ReserveStock $reserve, private ShippingCalculator $shipping) {}

    /** @param array $data Data yang sudah disahkan oleh CheckoutRequest. */
    public function handle(Cart $cart, array $data): Order
    {
        $lines = $cart->lines()->sortBy('book.id');

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Troli anda kosong.']);
        }

        $byPost = $data['delivery_method'] === 'pos';
        $region = $byPost ? Region::fromState($data['state']) : Region::Barat;
        $subtotal = $cart->subtotal($region);
        $weight = $cart->weight();
        $shipping = match (true) {
            ! $byPost => 0,
            $weight === null => null,
            default => $this->shipping->quote($region, $weight, $subtotal),
        };

        if ($shipping === null) {
            throw ValidationException::withMessages(['state' => 'Kos pos untuk pesanan ini belum ditetapkan. Sila hubungi kami.']);
        }

        return DB::transaction(function () use ($lines, $data, $byPost, $region, $subtotal, $shipping): Order {
            foreach ($lines as $line) {
                if (! $this->reserve->handle($line->book, $line->quantity)) {
                    $left = $line->book->fresh()->available();

                    throw ValidationException::withMessages(['cart' => $left > 0
                        ? "{$line->book->title}: tinggal {$left} naskhah. Sila ubah kuantiti."
                        : "{$line->book->title} sudah habis. Sila keluarkan daripada troli."]);
                }
            }

            $contact = Contact::match($data['buyer_name'], $data['buyer_email'], $data['buyer_phone']);

            if (! empty($data['marketing_consent'])) {
                $contact->update(['marketing_consent_at' => $contact->marketing_consent_at ?? now()]);
            }

            $order = Order::create([
                ...Arr::only($data, ['buyer_name', 'buyer_email', 'buyer_phone', 'delivery_method']),
                ...($byPost ? Arr::only($data, ['address_line1', 'address_line2', 'postcode', 'city', 'state']) : []),
                'number' => Order::newNumber(),
                'contact_id' => $contact->id,
                'region' => $region,
                'subtotal_sen' => $subtotal,
                'shipping_sen' => $shipping,
                'total_sen' => $subtotal + $shipping,
                'status' => OrderStatus::MenungguBayaran,
                'expires_at' => now()->addMinutes(config('shop.hold_minutes')),
            ]);

            $order->items()->createMany($lines->map(fn ($line) => [
                'book_id' => $line->book->id,
                'title' => $line->book->title,
                'unit_price_sen' => $line->book->price($region),
                'quantity' => $line->quantity,
            ]));

            return $order;
        });
    }
}
