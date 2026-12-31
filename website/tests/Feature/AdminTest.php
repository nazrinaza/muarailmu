<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Resources\Books\Pages\CreateBook;
use App\Filament\Resources\Books\Pages\EditBook;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Widgets\EventSeats;
use App\Filament\Widgets\SalesChart;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Newsletter;
use App\Models\Order;
use App\Models\ShippingRate;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $this->book = Book::where('slug', 'sujud-sebuah-cinta')->first();

        $this->order = Order::create([
            'number' => 'MI-TEST', 'contact_id' => Contact::match('Ali', 'a@example.com', '+60123456789')->id,
            'buyer_name' => 'Ali', 'buyer_email' => 'a@example.com', 'buyer_phone' => '+60123456789', 'delivery_method' => 'pos',
            'region' => 'barat', 'subtotal_sen' => 3500, 'shipping_sen' => 800, 'total_sen' => 4300,
            'status' => 'dibayar', 'stock_state' => 'ditolak', 'expires_at' => now(), 'paid_at' => now(),
        ]);
        $this->order->items()->create(['book_id' => $this->book->id, 'title' => 'Sujud', 'unit_price_sen' => 3500, 'quantity' => 1]);
    }

    private function as(Role $role): User
    {
        $user = User::where('role', $role)->first();
        $this->actingAs($user);

        return $user;
    }

    public static function access(): array
    {
        return [
            [Role::Pemilik, ['books', 'orders', 'contacts', 'shipping-rates', 'users', 'events', 'articles', 'newsletters']],
            [Role::PengurusKedai, ['books', 'orders', 'contacts']],
            [Role::Penyelaras, ['contacts', 'events']],
            [Role::Editor, ['articles', 'newsletters']],
        ];
    }

    #[DataProvider('access')]
    public function test_roles_only_open_their_own_pages(Role $role, array $allowed): void
    {
        $this->as($role);
        $this->get('/admin')->assertOk();
        $draft = Article::create(['title' => 'D', 'slug' => 'd', 'author' => 'P', 'body' => []]);

        $letter = Newsletter::create(['subject' => 'B', 'body' => '<p>B</p>']);

        $urls = [
            'books' => ['/admin/books', '/admin/books/create', "/admin/books/{$this->book->id}/edit"],
            'orders' => ['/admin/orders', '/admin/orders/MI-TEST'],
            'contacts' => ['/admin/contacts', '/admin/contacts/create', "/admin/contacts/{$this->order->contact_id}/edit"],
            'shipping-rates' => ['/admin/shipping-rates', '/admin/shipping-rates/'.ShippingRate::first()->id.'/edit'],
            'events' => ['/admin/events', '/admin/events/create', '/admin/events/'.Event::first()->id.'/edit'],
            'articles' => ['/admin/articles', '/admin/articles/create', '/admin/articles/'.$draft->id.'/edit'],
            'newsletters' => ['/admin/newsletters', '/admin/newsletters/create', "/admin/newsletters/{$letter->id}/edit", "/buletin/pratonton/{$letter->id}"],
            'users' => ['/admin/users', '/admin/users/'.auth()->id().'/edit'],
        ];

        foreach ($urls as $area => $list) {
            foreach ($list as $url) {
                $this->assertSame(in_array($area, $allowed) ? 200 : 403, $this->get($url)->status(), "{$role->value} {$url}");
            }
        }
    }

    public static function dashboards(): array
    {
        $shop = ['Jualan bulan ini', 'Jualan kitab', 'Kitab paling laris', 'Pesanan terkini', 'pesanan perlu dihantar'];
        $events = ['Program terdekat', 'Tempat program akan datang'];

        return [
            [Role::Pemilik, [...$shop, ...$events], ['Sudah terbit']],
            [Role::PengurusKedai, $shop, [...$events, 'Sudah terbit']],
            [Role::Penyelaras, $events, [...$shop, 'Sudah terbit']],
            [Role::Editor, ['Sudah terbit', 'Tiada apa yang tertangguh'], [...$shop, ...$events]],
        ];
    }

    #[DataProvider('dashboards')]
    public function test_dashboard_only_shows_what_the_role_manages(Role $role, array $see, array $hide): void
    {
        $this->as($role);
        $page = $this->get('/admin')->assertOk()->assertSee('Assalamualaikum');
        array_map($page->assertSee(...), $see);
        array_map($page->assertDontSee(...), $hide);
    }

    public function test_sales_chart_counts_paid_orders_and_keeps_empty_days(): void
    {
        $this->travelTo('2027-03-31 10:00');
        $this->as(Role::Pemilik);
        $this->order->update(['paid_at' => now()->setTime(0, 5)]);
        foreach ([['luput', null], ['dibayar', now()->subDays(6)], ['selesai', now()->subDays(7)], ['dipulangkan', now()]] as $i => [$status, $paid]) {
            $this->order->replicate()->fill(['number' => "MI-{$i}", 'status' => $status, 'paid_at' => $paid])->save();
        }

        $chart = Livewire::test(SalesChart::class)->set('filter', '7')->instance();
        $this->assertSame([4300, 0, 0, 0, 0, 0, 4300], array_values($chart->series()));

        $year = Livewire::test(SalesChart::class)->set('filter', 'tahun')->instance()->series();
        $this->assertCount(12, $year);
        $this->assertSame(12900, end($year));

        // Nilai penapis yang diubah dalam pelayar tidak boleh meminta tempoh lain.
        $this->assertCount(30, Livewire::test(SalesChart::class)->set('filter', '99999')->instance()->series());
    }

    public function test_payment_review_link_leads_to_the_affected_programs(): void
    {
        $this->as(Role::Penyelaras);
        $register = fn (Event $event) => $event->registrations()->create(['number' => 'MP-'.$event->id, 'contact_id' => $this->order->contact_id, 'name' => 'Ali', 'email' => 'a@example.com', 'phone' => '+60123456789', 'status' => 'perlu_semakan']);
        [$past, $other] = Event::take(2)->get();
        $past->update(['title' => 'Program sudah tamat', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);

        $register($past);
        $this->get('/admin')->assertSee("/admin/events/{$past->id}/edit");

        $register($other);
        $this->get('/admin/events')->assertDontSee('Program sudah tamat');
        $this->assertSame(1, preg_match('#href="([^"]*/admin/events\?filters[^"]*)"#', $this->get('/admin')->content(), $link));
        $this->get(html_entity_decode($link[1]))->assertSee('Program sudah tamat');
    }

    public function test_seat_bars_show_confirmed_and_pending_places(): void
    {
        $this->as(Role::Penyelaras);
        $event = Event::where('slug', 'contoh-kelas-berbayar')->first();
        foreach (['disahkan', 'disahkan', 'menunggu_bayaran', 'senarai_menunggu', 'dibatalkan'] as $i => $status) {
            $contact = Contact::match("P{$i}", "p{$i}@example.com", "+6012345670{$i}");
            $event->registrations()->create(['number' => "MP-{$i}", 'contact_id' => $contact->id, 'name' => "P{$i}", 'email' => "p{$i}@example.com", 'phone' => '+60123456700', 'status' => $status]);
        }

        Livewire::test(EventSeats::class)->assertSee('3 / 30')->assertSee('1 belum selesai bayar')->assertSee('1 dalam senarai menunggu')->assertSee('tiada had tempat');
    }

    public function test_guests_must_log_in(): void
    {
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    }

    public function test_book_prices_are_typed_in_ringgit_and_changes_are_logged(): void
    {
        $user = $this->as(Role::PengurusKedai);
        $book = $this->book;

        Livewire::test(EditBook::class, ['record' => $book->id])
            ->assertFormSet(['price_west_sen' => '35.00'])
            ->fillForm(['price_west_sen' => '36.5'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame(3650, $book->fresh()->price_west_sen);
        $log = AuditLog::latest('id')->first();
        $this->assertSame([$user->id, ['price_west_sen' => 3500], ['price_west_sen' => 3650]], [$log->user_id, $log->before, $log->after]);
    }

    public function test_publishing_requires_price_and_weight(): void
    {
        $this->as(Role::Pemilik);
        $form = Livewire::test(CreateBook::class)->fillForm(['title' => 'Baharu', 'slug' => 'baharu', 'author' => 'A', 'stock' => 1]);
        $form->fillForm(['published_at' => now()])->call('create')->assertHasFormErrors(['price_west_sen', 'price_east_sen', 'weight_g']);
        $form->fillForm(['published_at' => null])->call('create')->assertHasNoFormErrors();
    }

    public function test_order_actions(): void
    {
        $this->as(Role::PengurusKedai);

        Livewire::test(ViewOrder::class, ['record' => 'MI-TEST'])
            ->assertActionHidden('accept')
            ->callAction('ship', ['courier' => 'Pos Laju', 'tracking_number' => 'EN1'])->assertHasNoFormErrors();
        $this->assertSame(OrderStatus::Dihantar, $this->order->fresh()->status);

        $stock = $this->book->fresh()->stock;
        Livewire::test(ViewOrder::class, ['record' => 'MI-TEST'])->callAction('refund', ['staff_note' => 'Rosak', 'restock' => true]);
        $this->assertSame([OrderStatus::Dipulangkan, $stock + 1], [$this->order->fresh()->status, $this->book->fresh()->stock]);
    }

    public function test_owner_cannot_change_own_role(): void
    {
        $owner = $this->as(Role::Pemilik);
        Livewire::test(EditUser::class, ['record' => $owner->id])->fillForm(['role' => Role::Editor->value])->call('save');
        $this->assertSame(Role::Pemilik, $owner->fresh()->role);
    }

    public function test_two_factor_secret_is_encrypted(): void
    {
        $user = $this->as(Role::Pemilik);
        $user->saveAppAuthenticationSecret('RAHSIA');
        $this->assertSame('RAHSIA', $user->fresh()->getAppAuthenticationSecret());
        $this->assertNotSame('RAHSIA', $user->fresh()->getRawOriginal('app_authentication_secret'));
    }
}
