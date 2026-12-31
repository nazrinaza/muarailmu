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
        $payload = self::payload($request);

        if (! $securePay->verify($payload)) {
            // Bentuk permintaan sahaja. Nilainya mengandungi butiran pembeli.
            Log::warning('SecurePay: checksum tidak sah', [
                'jenis' => $request->headers->get('Content-Type'),
                'bait' => strlen($request->getContent()),
                'query' => self::names($request->query()),
                'kunci' => self::names($payload),
            ]);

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

        $successful = ($payload['payment_status'] ?? null) === 'true';

        if ($successful && $payable->paid_at === null) {
            try {
                $check->handle($payable);
            } catch (Throwable $e) {
                report($e); // callback atau orders:settle akan mengesahkannya kemudian
            }
        }

        return redirect($payable->publicUrl(unfinished: ! $successful), 303);
    }

    /**
     * Callback sebenar pernah sampai tanpa medan borang: JSON tanpa Content-Type dan query string
     * tidak kelihatan dalam post(). Sumbernya tidak penting, kerana checksum tetap disemak.
     */
    private static function payload(Request $request): array
    {
        $json = json_decode($request->getContent(), true);

        if (is_array($json)) {
            return array_map(fn (mixed $value) => is_bool($value) ? ($value ? 'true' : 'false') : $value, $json);
        }

        return $request->post() ?: $request->query();
    }

    /** Nama medan yang munasabah sahaja, supaya badan yang salah dibaca tidak masuk ke dalam log. */
    private static function names(array $fields): array
    {
        return array_values(preg_grep('/^\w{1,40}$/', array_map('strval', array_keys($fields))));
    }
}
