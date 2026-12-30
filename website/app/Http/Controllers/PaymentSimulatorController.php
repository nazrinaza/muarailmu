<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmPayment;
use App\Services\SecurePay;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengganti SecurePay di komputer pembangun. Laluannya hanya wujud apabila APP_ENV=local. */
final class PaymentSimulatorController extends Controller
{
    public function show(Request $request): View
    {
        return view('dev.payment', ['fields' => $request->post()]);
    }

    public function finish(Request $request, SecurePay $securePay, ConfirmPayment $confirm): View
    {
        $payable = ConfirmPayment::find((string) $request->post('order_number'));

        $payload = [
            'order_number' => $payable->number,
            'transaction_amount' => SecurePay::toRinggit($payable->total_sen),
            'payment_status' => $request->post('result') === 'berjaya' ? 'true' : 'false',
            'merchant_reference_number' => 'SIMULASI-'.random_int(100000, 999999),
            'source' => 'Simulator',
        ];
        $payload['checksum'] = $securePay->signCallback($payload);

        if ($request->post('result') !== 'lewat' && $securePay->verify($payload)) {
            $confirm->handle($payload);
        }

        return view('pages.pay', ['payable' => $payable, 'url' => route('securepay.return'), 'fields' => $payload]);
    }
}
