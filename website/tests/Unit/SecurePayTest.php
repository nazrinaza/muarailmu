<?php

namespace Tests\Unit;

use App\Services\SecurePay;
use PHPUnit\Framework\TestCase;

class SecurePayTest extends TestCase
{
    /** Contoh daripada docs.securepay.my. */
    public function test_official_request_example(): void
    {
        $gateway = new SecurePay('', 'u', 't', '159026b3b7348e2390e5a2e7a1c8466073db239c1e6800b8c27e36946b1f8713');

        $this->assertSame('75b54e403151b1e9b413df8ce5c426ef0dbbc9adcec58b8f5dd5c9c5c6b78844', $gateway->sign([
            'buyer_email' => 'amsyar@gmail.com', 'buyer_name' => 'AHMAD AMSYAR MOHD ALI', 'buyer_phone' => '+60123121678',
            'order_number' => '20200425132755', 'product_description' => 'Payment for order no 20200425132755',
            'transaction_amount' => '1540.40', 'uid' => '2aaa1633-e63f-4371-9b85-91d936aa56a1',
        ]));
    }

    public function test_money_conversion(): void
    {
        $this->assertSame([3500, 3550, 3505, null, null, null], array_map(SecurePay::toSen(...), ['35', '35.5', '35.05', '35.055', '-1', "35\n"]));
        $this->assertSame('100.20', SecurePay::toRinggit(10020));
    }
}
