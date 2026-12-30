<?php

namespace App\Http\Controllers;

use App\Actions\CheckPayment;
use App\Actions\ConfirmPayment;
use App\Services\SecurePay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

final class SecurePayController extends Controller
{
    public function callback(Request $request, SecurePay $securePay, ConfirmPayment $confirm): Response
    {
        $payload = $request->post();

        if (! $securePay->verify($payload)) {
            Log::warning('SecurePay: checksum tidak sah', ['kunci' => array_keys($payload)]);

            return response('checksum tidak sah', 403);
        }

        // Tanpa butiran pembeli. Membezakan callback daripada pengesahan melalui halaman kembali.
        Log::info('SecurePay: callback diterima', ['nombor' => $payload['order_number'] ?? null, 'berjaya' => $payload['payment_status'] ?? null]);
        $confirm->handle($payload);

        return response('OK');
    }

    /** Pelayar kembali di sini. Kandungannya tidak dipercayai sebagai bukti bayaran; server bertanya sendiri kepada API. */
    public function return(Request $request, SecurePay $securePay, CheckPayment $check): RedirectResponse
    {
        $payload = $request->post();
        abort_unless($securePay->verify($payload), 403);

        $payable = ConfirmPayment::find((string) ($payload['order_number'] ?? ''));

        if (($payload['payment_status'] ?? null) === 'true' && $payable->paid_at === null) {
            try {
                $check->handle($payable);
            } catch (Throwable $e) {
                report($e); // callback atau orders:settle akan mengesahkannya kemudian
            }
        }

        return redirect($payable->publicUrl(), 303);
    }
}
