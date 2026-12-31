<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Event;
use App\Models\User;
use App\Services\SecurePay;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app['env'] = 'staging';
        config(['shop.staging' => ['user' => 'uji', 'password' => 'rahsia-ujian'], 'services.securepay' => ['url' => 'https://sandbox.securepay.my/api/v1', 'uid' => 'uid', 'token' => 'token', 'checksum_token' => 'rahsia']]);
    }

    public function test_every_page_needs_the_password(): void
    {
        foreach (['/', '/admin/login', '/kitab', '/sitemap.xml'] as $url) {
            $this->get($url)->assertUnauthorized()->assertHeader('WWW-Authenticate')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
        $this->withBasicAuth('uji', 'salah')->get('/')->assertUnauthorized();
        $this->withBasicAuth('uji', 'rahsia-ujian')->get('/')->assertOk()->assertSee('Laman ujian')->assertHeader('X-Robots-Tag');
    }

    public function test_missing_password_locks_the_site(): void
    {
        config(['shop.staging' => ['user' => null, 'password' => null]]);
        $this->withBasicAuth('', '')->get('/')->assertUnauthorized();
    }

    public function test_securepay_can_reach_its_callback_without_the_password(): void
    {
        $payload = ['order_number' => 'MI-TIADA', 'payment_status' => 'true'];
        $this->post('/securepay/callback', $payload)->assertForbidden();
        $this->post('/securepay/callback', $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)])->assertOk();
    }

    public function test_callback_is_read_in_every_form_securepay_may_send(): void
    {
        $payload = ['order_number' => 'MI-TIADA', 'payment_status' => 'true'];
        $signed = $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)];
        $json = json_encode(['payment_status' => true] + $signed);
        $form = 'application/x-www-form-urlencoded';

        foreach ([[$json, 'application/json'], [$json, ''], [$json, 'text/plain'], [$json, $form]] as [$body, $type]) {
            $this->call('POST', '/securepay/callback', server: ['CONTENT_TYPE' => $type], content: $body)->assertOk();
        }
        $this->call('POST', '/securepay/callback?'.http_build_query($signed))->assertOk();
        $this->call('POST', '/securepay/callback?'.http_build_query(['order_number' => 'MI-LAIN'] + $signed))->assertForbidden();
    }

    public function test_rejected_callback_logs_its_shape_but_no_buyer_details(): void
    {
        Log::spy();
        $this->call('POST', '/securepay/callback', server: ['CONTENT_TYPE' => 'text/plain'], content: '{"buyer_email":"pembeli@example.com"}')->assertForbidden();
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context) => $context['kunci'] === ['buyer_email']
            && $context['jenis'] === 'text/plain' && ! str_contains(json_encode($context), 'pembeli@example.com'));
    }

    public function test_live_site_is_open(): void
    {
        $this->app['env'] = 'production';
        $this->get('/')->assertOk()->assertDontSee('Laman ujian')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_sample_data_has_no_known_staff_password(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $this->assertSame(0, User::count());
        $this->assertTrue(Event::exists() && Book::where('stock', '>', 0)->exists());
    }

    public function test_install_refuses_unsafe_settings(): void
    {
        config(['services.securepay.url' => 'https://securepay.my/api/v1', 'app.debug' => true]);
        $this->artisan('app:install')->expectsOutputToContain('Staging tidak boleh menerima wang sebenar')->assertFailed();
    }

    public function test_owner_can_be_created_without_a_terminal(): void
    {
        $this->artisan('staff:owner', ['email' => 'pemilik@example.com', 'name' => 'Pemilik', '--jana' => true])->expectsOutputToContain('Kata laluan sementara')->assertSuccessful();
        $this->assertSame(1, User::count());
    }

    public function test_public_address_with_local_env_never_keeps_demo_staff(): void
    {
        Storage::fake('public');
        $this->app['env'] = 'local';

        config(['app.url' => 'http://localhost:8000']);
        $this->seed(DemoSeeder::class);
        $this->assertGreaterThan(0, User::count());

        config(['app.url' => 'http://staging.muarailmu.com:8000']);
        $this->artisan('app:install --check')->expectsOutputToContain('APP_ENV sepadan dengan alamat: ')->assertFailed();
        $this->seed(DemoSeeder::class);
        $this->assertSame(0, User::count());
    }
}
