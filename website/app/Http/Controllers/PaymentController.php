<?php

namespace App\Http\Controllers;

use App\Actions\CheckPayment;
use App\Contracts\Payable;
use App\Models\Order;
use App\Models\Registration;
use App\Services\SecurePay;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

final class PaymentController extends Controller
{
    public function __construct(private SecurePay $securePay, private CheckPayment $check) {}

    public function order(Order $order): View|RedirectResponse
    {
        return $this->open($order);
    }

    public function registration(Registration $registration): View|RedirectResponse
    {
        return $this->open($registration);
    }

    private function open(Payable $payable): View|RedirectResponse
    {
        if (! $payable->canBePaid() || ! $this->securePay->ready()) {
            return redirect($payable->publicUrl());
        }

        // SecurePay membenarkan nombor yang sama dibayar dua kali, jadi pastikan ia belum dibayar.
        try {
            $this->check->handle($payable);
        } catch (Throwable $e) {
            report($e);

            return redirect($payable->publicUrl())->withErrors(['cart' => 'Halaman bayaran tidak dapat dibuka sekarang. Sila cuba sebentar lagi.']);
        }

        if (! $payable->refresh()->canBePaid()) {
            return redirect($payable->publicUrl());
        }

        return view('pages.pay', [
            'payable' => $payable,
            'url' => $this->securePay->paymentUrl(),
            'fields' => $this->securePay->paymentFields($payable),
        ]);
    }
}
