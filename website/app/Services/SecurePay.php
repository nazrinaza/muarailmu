<?php

namespace App\Services;

use App\Contracts\Payable;
use Illuminate\Support\Facades\Http;

final class SecurePay
{
    private const SIGNED_FIELDS = [
        'buyer_email', 'buyer_name', 'buyer_phone', 'callback_url', 'order_number',
        'product_description', 'redirect_url', 'transaction_amount', 'uid',
    ];

    public function __construct(
        private string $url,
        private string $uid,
        private string $token,
        private string $checksumToken,
    ) {}

    public function ready(): bool
    {
        return $this->uid !== '' && $this->token !== '' && $this->checksumToken !== '';
    }

    /** Simulator tempatan tiada API status untuk ditanya. */
    public function simulated(): bool
    {
        return $this->uid === 'simulasi';
    }

    public function paymentUrl(): string
    {
        return rtrim($this->url, '/').'/payments';
    }

    /** Medan borang yang dihantar pelayar ke SecurePay, sama seperti plugin rasmi mereka. */
    public function paymentFields(Payable $payable): array
    {
        $payer = $payable->payer();
        $fields = [
            'buyer_email' => $payer['email'],
            'buyer_name' => $payer['name'],
            'buyer_phone' => $payer['phone'],
            'callback_url' => route('securepay.callback'),
            'order_number' => $payable->number,
            'product_description' => $payable->paymentDescription(),
            'redirect_url' => route('securepay.return'),
            'transaction_amount' => self::toRinggit($payable->total_sen),
            'uid' => $this->uid,
        ];
        $checksum = $this->sign($fields);
        unset($fields['uid']);

        return $fields + [
            'token' => $this->token,
            'checksum' => $checksum,
            'cancel_url' => $payable->publicUrl(unfinished: true),
            'timeout_url' => $payable->publicUrl(unfinished: true),
        ];
    }

    public function sign(array $fields): string
    {
        $values = array_map(fn (string $key) => $fields[$key] ?? '', self::SIGNED_FIELDS);

        return hash_hmac('sha256', implode('|', $values), $this->checksumToken);
    }

    /** Callback: semua medan kecuali checksum, disusun mengikut kunci. */
    public function verify(array $payload): bool
    {
        $given = $payload['checksum'] ?? null;
        unset($payload['checksum']);

        if (! $this->ready() || ! is_string($given) || array_filter($payload, 'is_array')) {
            return false;
        }

        return hash_equals($this->signCallback($payload), $given);
    }

    public function signCallback(array $payload): string
    {
        ksort($payload, SORT_STRING);

        return hash_hmac('sha256', implode('|', $payload), $this->checksumToken);
    }

    /** Status daripada API, atau null jika transaksi tiada. Bentuknya sama seperti callback. */
    public function status(Payable $payable): ?array
    {
        $response = Http::withBasicAuth($this->uid, $this->token)
            ->acceptJson()
            ->timeout(8)
            ->get($this->paymentUrl().'/status/'.$payable->number);

        if ($response->notFound()) {
            return null;
        }

        $data = $response->throw()->json();

        if (! is_array($data) || ($data['order_number'] ?? null) !== $payable->number) {
            return null;
        }

        $data['payment_status'] = in_array($data['payment_status'] ?? null, [true, 'true'], true) ? 'true' : 'false';

        return $data;
    }

    public static function toRinggit(int $sen): string
    {
        return sprintf('%d.%02d', intdiv($sen, 100), $sen % 100);
    }

    /** "35.00" menjadi 3500. Tiada float, jadi tiada ralat pembundaran. */
    public static function toSen(string $ringgit): ?int
    {
        return preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/D', $ringgit, $m)
            ? (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0')
            : null;
    }
}
