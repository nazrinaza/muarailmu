<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Enums\Region;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\Cart;
use App\Services\SecurePay;
use App\Services\ShippingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CheckoutController extends Controller
{
    public function show(Cart $cart, ShippingCalculator $shipping, SecurePay $securePay): View|RedirectResponse
    {
        if ($cart->lines()->isEmpty()) {
            return to_route('cart.show');
        }

        // Untuk paparan sahaja. PlaceOrder mengira semula semuanya semasa pesanan dibuat.
        $quotes = collect(Region::cases())->mapWithKeys(fn (Region $region) => [$region->value => [
            'subtotal' => $subtotal = $cart->subtotal($region),
            'shipping' => $cart->weight() === null ? null : $shipping->quote($region, $cart->weight(), $subtotal),
        ]]);

        return view('pages.checkout', ['cart' => $cart, 'quotes' => $quotes, 'ready' => $securePay->ready()]);
    }

    public function store(CheckoutRequest $request, Cart $cart, PlaceOrder $placeOrder, SecurePay $securePay): RedirectResponse
    {
        if (! $securePay->ready()) {
            throw ValidationException::withMessages(['cart' => 'Pembayaran dalam talian belum dibuka. Sila hubungi kami.']);
        }

        $order = $placeOrder->handle($cart, $request->validated());
        $cart->clear();

        return redirect(URL::signedRoute('orders.pay', $order));
    }

    public function order(Order $order): View
    {
        return view('pages.orders.show', ['order' => $order->load('items')]);
    }
}
