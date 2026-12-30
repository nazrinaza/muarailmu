<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Resources\Books\Pages\CreateBook;
use App\Filament\Resources\Books\Pages\EditBook;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Contact;
use App\Models\Event;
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
            [Role::Pemilik, ['books', 'orders', 'contacts', 'shipping-rates', 'users', 'events', 'articles']],
            [Role::PengurusKedai, ['books', 'orders', 'contacts']],
            [Role::Penyelaras, ['contacts', 'events']],
            [Role::Editor, ['articles']],
        ];
    }

    #[DataProvider('access')]
    public function test_roles_only_open_their_own_pages(Role $role, array $allowed): void
    {
        $this->as($role);
        $this->get('/admin')->assertOk();
        $draft = Article::create(['title' => 'D', 'slug' => 'd', 'author' => 'P', 'body' => []]);

        $urls = [
            'books' => ['/admin/books', '/admin/books/create', "/admin/books/{$this->book->id}/edit"],
            'orders' => ['/admin/orders', '/admin/orders/MI-TEST'],
            'contacts' => ['/admin/contacts', '/admin/contacts/create', "/admin/contacts/{$this->order->contact_id}/edit"],
            'shipping-rates' => ['/admin/shipping-rates', '/admin/shipping-rates/'.ShippingRate::first()->id.'/edit'],
            'events' => ['/admin/events', '/admin/events/create', '/admin/events/'.Event::first()->id.'/edit'],
            'articles' => ['/admin/articles', '/admin/articles/create', '/admin/articles/'.$draft->id.'/edit'],
            'users' => ['/admin/users', '/admin/users/'.auth()->id().'/edit'],
        ];

        foreach ($urls as $area => $list) {
            foreach ($list as $url) {
                $this->assertSame(in_array($area, $allowed) ? 200 : 403, $this->get($url)->status(), "{$role->value} {$url}");
            }
        }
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
