<?php

namespace Tests\Feature;

use App\Actions\AdvanceOrder;
use App\Enums\OrderStatus;
use App\Mail\OrderPaid;
use App\Mail\OrderShipped;
use App\Models\Book;
use App\Models\Contact;
use App\Models\Order;
use App\Models\ShippingRate;
use App\Services\SecurePay;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        Http::preventStrayRequests();
        Storage::fake('public');
        config(['services.securepay' => ['url' => 'https://sandbox.securepay.my/api/v1', 'uid' => 'uid', 'token' => 'token', 'checksum_token' => 'rahsia']]);
        $this->seed(DemoSeeder::class);
        $this->book = Book::where('slug', 'tasawwuf-perlaksanaan-al-quran-dan-al-sunnah')->first();
    }

    private function buyer(array $override = []): array
    {
        return $override + [
            'buyer_name' => 'Ali Ahmad', 'buyer_email' => 'Ali@Example.com', 'buyer_phone' => '012-345 6789',
            'address_line1' => 'No 1', 'postcode' => '43000', 'city' => 'Kajang', 'state' => 'Selangor',
        ];
    }

    private function order(int $quantity = 2, array $buyer = []): Order
    {
        $this->post('/troli', ['book' => $this->book->id, 'quantity' => $quantity])->assertSessionHasNoErrors();
        $this->post('/checkout', $this->buyer($buyer))->assertSessionHasNoErrors()->assertRedirectContains('/bayar');

        return Order::latest('id')->first();
    }

    private function notify(Order $order, array $override = [])
    {
        $payload = $override + [
            'order_number' => $order->number, 'payment_status' => 'true', 'buyer_name' => ' Ali ', 'params' => '',
            'transaction_amount' => SecurePay::toRinggit($order->total_sen), 'merchant_reference_number' => 'MX1', 'token' => 'jangan-simpan',
        ];

        return $this->post('/securepay/callback', $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)]);
    }

    private function apiSays(Order $order, bool $paid): void
    {
        Http::fake(['*/payments/status/*' => Http::response(['order_number' => $order->number, 'payment_status' => $paid, 'transaction_amount' => SecurePay::toRinggit($order->total_sen), 'merchant_reference_number' => 'MX9'])]);
    }

    private function assertState(Order $order, OrderStatus $status, int $stock, int $reserved): void
    {
        $this->book->refresh();
        $this->assertSame([$status, $stock, $reserved], [$order->fresh()->status, $this->book->stock, $this->book->stock_reserved]);
    }

    public function test_public_pages_open(): void
    {
        foreach (['/', '/kitab', '/kitab?cari=sujud', '/kitab/sujud-sebuah-cinta', '/troli', '/tentang', '/hubungi', '/terma', '/privasi', '/penghantaran', '/pemulangan'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/kitab/sinar-hidupmu')->assertNotFound(); // draf
        $this->get('/kitab')->assertDontSee('Sinar Hidupmu');
    }

    public function test_price_and_shipping_follow_the_region(): void
    {
        $west = $this->order();
        $this->assertSame([5000, 800, 5800], [$west->subtotal_sen, $west->shipping_sen, $west->total_sen]);
        $this->assertSame(['ali@example.com', '+60123456789'], [$west->buyer_email, $west->buyer_phone]);

        $east = $this->order(2, ['state' => 'Sabah']);
        $this->assertSame([5400, 1500, 6900], [$east->subtotal_sen, $east->shipping_sen, $east->total_sen]);
        $this->assertSame(1, Contact::count());
    }

    public function test_client_cannot_set_price_or_status(): void
    {
        $order = $this->order(1, ['total_sen' => 1, 'status' => 'dibayar', 'subtotal_sen' => 1]);
        $this->assertSame([3300, OrderStatus::MenungguBayaran], [$order->total_sen, $order->status]);
    }

    public function test_checkout_rejects_bad_input_and_missing_rate(): void
    {
        $this->post('/troli', ['book' => $this->book->id]);
        $this->withHeader('Referer', 'http://localhost/')->post('/checkout', $this->buyer(['buyer_name' => 'A|B', 'buyer_phone' => '1', 'postcode' => 'x', 'state' => 'Texas']))
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['buyer_name', 'buyer_phone', 'postcode', 'state']);

        ShippingRate::query()->delete();
        $this->post('/checkout', $this->buyer())->assertSessionHasErrors('state');
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_is_closed_without_securepay_keys(): void
    {
        config(['services.securepay.uid' => null]);
        $this->post('/troli', ['book' => $this->book->id]);
        $this->post('/checkout', $this->buyer())->assertSessionHasErrors('cart');
        $this->post('/securepay/callback', ['order_number' => 'x', 'checksum' => hash_hmac('sha256', 'x', '')])->assertForbidden();
    }

    public function test_stock_cannot_be_oversold(): void
    {
        $this->book->update(['stock' => 2]);
        $this->post('/troli', ['book' => $this->book->id, 'quantity' => 2]);
        Book::whereKey($this->book->id)->update(['stock_reserved' => 1]);
        $this->post('/checkout', $this->buyer())->assertSessionHasErrors('cart');
        $this->assertSame([0, 1], [Order::count(), $this->book->fresh()->stock_reserved]);
    }

    public function test_payment_page_carries_a_valid_checksum(): void
    {
        Http::fake(['*' => Http::response(status: 404)]); // belum ada cubaan bayaran
        $order = $this->order();
        $html = $this->get(\URL::signedRoute('orders.pay', $order))->assertOk()->getContent();
        $base = route('securepay.callback');
        $expected = hash_hmac('sha256', "ali@example.com|Ali Ahmad|+60123456789|{$base}|{$order->number}|Bayaran pesanan {$order->number}|".route('securepay.return').'|58.00|uid', 'rahsia');
        $this->assertStringContainsString($expected, $html);
        $this->assertStringContainsString('https://sandbox.securepay.my/api/v1/payments', $html);
        $this->get("/pesanan/{$order->number}/bayar")->assertForbidden();
    }

    public function test_paid_once_even_if_callback_repeats(): void
    {
        $order = $this->order();
        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2);
        $this->notify($order)->assertOk();
        $this->notify($order)->assertOk();
        $this->assertState($order, OrderStatus::Dibayar, 18, 0);
        Mail::assertQueued(OrderPaid::class, 1);
        $this->assertArrayNotHasKey('token', $order->payments()->sole()->payload);
    }

    public function test_tampered_callback_is_rejected(): void
    {
        $order = $this->order();
        $this->notify($order, ['checksum' => 'palsu'])->assertForbidden();
        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2);
    }

    public function test_failed_payment_can_be_retried(): void
    {
        $order = $this->order();
        $this->notify($order, ['payment_status' => 'false']);
        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2);
        $this->notify($order);
        $this->assertState($order, OrderStatus::Dibayar, 18, 0);
    }

    public function test_wrong_amount_needs_review_and_staff_can_accept(): void
    {
        $order = $this->order();
        $this->notify($order, ['transaction_amount' => '1.00']);
        $this->assertState($order, OrderStatus::PerluSemakan, 20, 2);
        Mail::assertNothingQueued();
        app(AdvanceOrder::class)->accept($order, 'Disahkan');
        $this->assertState($order, OrderStatus::Dibayar, 18, 0);
    }

    public function test_late_payment_needs_review_and_respects_stock(): void
    {
        Http::fake(['*' => Http::response(status: 404)]);
        $order = $this->order();
        $this->travel(31)->minutes();
        $this->artisan('orders:settle')->assertSuccessful();
        $this->assertState($order, OrderStatus::Luput, 20, 0);
        $this->notify($order);
        $this->assertState($order, OrderStatus::PerluSemakan, 20, 0);

        $this->book->update(['stock' => 1]);
        try {
            app(AdvanceOrder::class)->accept($order, 'x');
            $this->fail('Sepatutnya ditolak');
        } catch (ValidationException) {
        }
        $this->assertState($order, OrderStatus::PerluSemakan, 1, 0);

        $this->book->update(['stock' => 5]);
        app(AdvanceOrder::class)->accept($order, 'x');
        $this->assertState($order, OrderStatus::Dibayar, 3, 0);
    }

    public function test_settle_recovers_a_missed_callback(): void
    {
        $order = $this->order();
        $this->apiSays($order, true);
        $this->artisan('orders:settle --check');
        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2); // terlalu awal
        $this->travel(11)->minutes();
        $this->artisan('orders:settle --check');
        $this->assertState($order, OrderStatus::Dibayar, 18, 0);
    }

    public function test_settle_expires_even_if_the_api_is_down(): void
    {
        $order = $this->order();
        Http::fake(['*' => Http::response(status: 500)]);
        $this->travel(11)->minutes();
        $this->artisan('orders:settle --check');
        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2);
        $this->travel(20)->minutes();
        $this->artisan('orders:settle');
        $this->assertState($order, OrderStatus::Luput, 20, 0);
    }

    public function test_paying_again_first_records_a_payment_whose_callback_was_lost(): void
    {
        $order = $this->order();
        $this->apiSays($order, true);
        $this->get(\URL::signedRoute('orders.pay', $order))->assertRedirect($order->publicUrl());
        $this->assertState($order, OrderStatus::Dibayar, 18, 0);
    }

    public function test_no_new_attempt_while_the_api_is_down(): void
    {
        $order = $this->order();
        Http::fake(['*' => Http::response(status: 500)]);
        $this->followingRedirects()->get(\URL::signedRoute('orders.pay', $order))->assertOk()->assertSee('tidak dapat dibuka');
        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2);
    }

    public function test_return_confirms_only_what_the_api_confirms(): void
    {
        $order = $this->order();
        $this->apiSays($order, true);
        $payload = ['order_number' => $order->number, 'payment_status' => 'true'];
        $this->post('/securepay/return', $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)])->assertStatus(303);
        $this->assertState($order, OrderStatus::Dibayar, 18, 0);
    }

    public function test_return_alone_does_not_mark_an_order_paid(): void
    {
        $order = $this->order();
        $this->apiSays($order, false);
        $payload = ['order_number' => $order->number, 'payment_status' => 'true'];
        $response = $this->post('/securepay/return', $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)])->assertStatus(303);
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('mengesahkan bayaran');
        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2);
        $this->get("/pesanan/{$order->number}")->assertForbidden();
    }

    public function test_cancelled_payment_invites_the_buyer_to_pay_again(): void
    {
        $order = $this->order();
        $fields = app(SecurePay::class)->paymentFields($order);
        $payload = ['order_number' => $order->number, 'payment_status' => 'false'];
        $returned = $this->post('/securepay/return', $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)])->headers->get('Location');

        foreach ([$fields['cancel_url'], $fields['timeout_url'], $returned] as $url) {
            $this->get($url)->assertOk()->assertSee('Bayaran belum selesai')->assertSee('Bayar sekarang')->assertDontSee('mengesahkan bayaran');
        }

        $this->assertState($order, OrderStatus::MenungguBayaran, 20, 2);
        $this->get($order->publicUrl().'&bayaran=belum')->assertForbidden(); // tandatangan meliputi parameter ini

        // Pautan yang sama selepas dibayar mesti menunjukkan resit, bukan mengajak membayar lagi
        $this->notify($order);
        $this->get($fields['cancel_url'])->assertSee('bayaran diterima')->assertDontSee('Bayar sekarang');
    }

    public function test_every_status_page_renders(): void
    {
        $order = $this->order();
        foreach (OrderStatus::cases() as $status) {
            $order->update(['status' => $status]);
            $this->get($order->publicUrl())->assertOk();
        }
    }

    public function test_shipping_refund_and_receipt_keep_old_price(): void
    {
        $order = $this->order();
        $this->notify($order);
        $this->book->update(['price_west_sen' => 9900]);
        $this->assertSame(2500, $order->items()->sole()->unit_price_sen);

        app(AdvanceOrder::class)->ship($order, 'Pos Laju', 'EN1');
        Mail::assertQueued(OrderShipped::class);
        app(AdvanceOrder::class)->refund($order, 'Rosak', true);
        $this->assertState($order, OrderStatus::Dipulangkan, 20, 0);

        $this->expectException(ValidationException::class);
        app(AdvanceOrder::class)->process($order);
    }

    public function test_emails_carry_the_logo_and_brand_in_malay(): void
    {
        $mail = new OrderPaid($this->order());
        $html = $mail->render();
        $this->assertStringContainsString(asset('images/logo-emel.png'), $html);
        $this->assertFileExists(public_path('images/logo-emel.png'));
        $this->assertStringContainsString('#1F374F', $html);
        $this->assertStringContainsString(config('shop.legal_name'), $html);
        $mail->assertSeeInText(config('shop.legal_name'));
        $mail->assertDontSeeInHtml('All rights reserved');
        $mail->assertDontSeeInText('All rights reserved');
    }

    public function test_receipt_pdf_is_only_for_confirmed_payments(): void
    {
        $order = $this->order();
        $this->get($order->receiptUrl())->assertNotFound();
        $this->notify($order);
        $order = $order->fresh();

        $this->assertSame($order->total_sen, array_sum(array_column($order->receiptLines(), 2)));
        $response = $this->get($order->receiptUrl())->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', "attachment; filename=\"Resit-{$order->number}.pdf\"");
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->get(route('orders.receipt', $order))->assertForbidden();
        $this->get($order->publicUrl())->assertSee('Muat turun resit');
        $this->assertStringContainsString('Muat turun resit', (new OrderPaid($order))->render());

        foreach ([OrderStatus::PerluSemakan, OrderStatus::Dipulangkan] as $status) {
            $order->update(['status' => $status]);
            $this->get($order->receiptUrl())->assertNotFound();
            $this->get($order->publicUrl())->assertDontSee('Muat turun resit');
        }
    }

    public function test_emails_render(): void
    {
        $order = $this->order();
        $this->assertStringContainsString('RM58.00', (new OrderPaid($order))->render());
        $order->update(['courier' => 'Pos Laju', 'tracking_number' => 'EN1']);
        $this->assertStringContainsString('EN1', (new OrderShipped($order))->render());
    }

    public function test_simulator_does_not_exist_outside_local(): void
    {
        $this->post('/dev/payments/finish')->assertNotFound();
    }
}
