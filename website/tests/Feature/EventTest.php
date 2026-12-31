<?php

namespace Tests\Feature;

use App\Actions\ManageRegistration;
use App\Actions\RepeatEvent;
use App\Enums\RegistrationStatus as S;
use App\Enums\Role;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\RelationManagers\RegistrationsRelationManager;
use App\Filament\Support\ParticipantCsv;
use App\Mail\RegistrationUpdate;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\SecurePay;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        Http::preventStrayRequests();
        Storage::fake('public');
        config(['services.securepay' => ['url' => 'https://sandbox.securepay.my/api/v1', 'uid' => 'uid', 'token' => 'token', 'checksum_token' => 'rahsia']]);
        $this->travelTo('2027-01-04 10:00:00');
    }

    private function event(array $override = []): Event
    {
        return Event::create($override + [
            'title' => 'Kuliah', 'slug' => 'kuliah', 'type' => 'kuliah', 'starts_at' => '2027-01-24 08:00', 'ends_at' => '2027-01-24 17:00',
            'venue' => 'Dewan', 'published_at' => now()->subDay(),
        ]);
    }

    private function register(Event $event, string $email, array $override = [])
    {
        return $this->withoutMiddleware(ThrottleRequests::class)
            ->post("/aktiviti/{$event->slug}/daftar", $override + ['name' => 'Ali', 'email' => $email, 'phone' => '012'.str_pad((string) (crc32($email) % 10_000_000), 7, '0', STR_PAD_LEFT)]);
    }

    private function latest(): Registration
    {
        return Registration::latest('id')->first();
    }

    private function pay(Registration $registration, string $amount = '20.00', string $status = 'true')
    {
        $payload = ['order_number' => $registration->number, 'payment_status' => $status, 'transaction_amount' => $amount, 'merchant_reference_number' => 'MX1'];

        return $this->post('/securepay/callback', $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)]);
    }

    private function as(Role $role): User
    {
        $user = User::create(['name' => $role->getLabel(), 'email' => uniqid().'@example.com', 'password' => 'x', 'role' => $role]);
        $this->actingAs($user);

        return $user;
    }

    public function test_public_pages(): void
    {
        $event = $this->event();
        $this->event(['slug' => 'draf', 'title' => 'Rahsia', 'published_at' => null]);

        $this->get('/aktiviti?bulan=2027-01')->assertOk()->assertSee('Ahad, 24 Januari 2027, 8.00 pagi hingga 5.00 petang')->assertSee('Januari 2027')->assertDontSee('Rahsia');
        $this->get('/aktiviti?bulan=rosak')->assertOk();
        $this->get('/aktiviti/kuliah')->assertOk()->assertSee('Daftar percuma');
        $this->get('/')->assertSee('Program akan datang');
        $this->get('/aktiviti/draf')->assertNotFound();
        $this->register(Event::where('slug', 'draf')->first(), 'a@example.com')->assertNotFound();

        $this->as(Role::Editor);
        $this->get('/aktiviti/draf')->assertNotFound();
        $this->as(Role::Penyelaras);
        $this->get('/aktiviti/draf')->assertOk()->assertSee('Pratonton');
        $this->assertSame(0, $event->registrations()->count());
    }

    public function test_free_registration_is_confirmed_and_private(): void
    {
        $event = $this->event(['is_online' => true, 'online_url' => 'https://meet.example.com/rahsia']);
        $this->get('/aktiviti/kuliah')->assertDontSee('meet.example.com');

        $response = $this->register($event, 'Ali@Example.com', ['status' => 'x', 'total_sen' => 5]);
        $registration = $this->latest();
        $this->assertSame([S::Disahkan, 'ali@example.com', 0], [$registration->status, $registration->email, $registration->total_sen]);
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('disahkan')->assertSee('meet.example.com');
        $this->get("/pendaftaran/{$registration->number}")->assertForbidden();
        Mail::assertQueued(RegistrationUpdate::class, 1);
    }

    public function test_someone_elses_email_does_not_reveal_their_registration(): void
    {
        $event = $this->event();
        $this->register($event, 'a@example.com');
        $this->register($event, 'a@example.com')->assertRedirect(route('events.show', 'kuliah').'#daftar')->assertSessionHasErrors('email');
        $this->register($event, 'a@example.com')->assertSessionHasErrors('email');
        $this->assertSame(1, Registration::count());
        Mail::assertQueued(RegistrationUpdate::class, 2); // pengesahan, kemudian satu pautan semula sahaja dalam 10 minit
    }

    public function test_validation_returns_to_the_form(): void
    {
        $this->register($this->event(), 'bukan-emel', ['name' => 'A|B', 'phone' => '1'])->assertRedirect(route('events.show', 'kuliah').'#daftar')->assertSessionHasErrors(['name', 'email', 'phone']);
    }

    public function test_full_event_uses_a_waiting_list_in_order(): void
    {
        $event = $this->event(['capacity' => 1]);
        foreach (['a', 'b', 'c'] as $who) {
            $this->register($event, "{$who}@example.com");
        }
        [$a, $b, $c] = Registration::orderBy('id')->get()->all();
        $this->assertSame([S::Disahkan, S::SenaraiMenunggu, S::SenaraiMenunggu], [$a->status, $b->status, $c->status]);
        $this->get('/aktiviti/kuliah')->assertSee('Sertai senarai menunggu');

        $this->post("/pendaftaran/{$a->number}/batal")->assertForbidden();
        $this->post(URL::signedRoute('registrations.cancel', $a))->assertRedirect($a->publicUrl());
        $this->assertSame([S::Dibatalkan, S::Disahkan, S::SenaraiMenunggu], [$a->fresh()->status, $b->fresh()->status, $c->fresh()->status]);

        $this->register($event, 'a@example.com'); // boleh mendaftar semula, di hujung barisan
        $this->assertSame(S::SenaraiMenunggu, $this->latest()->status);
    }

    public function test_participant_can_cancel_until_24_hours_before(): void
    {
        $this->register($this->event(), 'a@example.com'); // mula 24 Januari, 8.00 pagi
        $registration = $this->latest();

        $this->travelTo('2027-01-23 08:00:00');
        $this->get($registration->publicUrl())->assertDontSee('Batalkan pendaftaran')->assertSee('Tidak dapat hadir?');
        $this->post(URL::signedRoute('registrations.cancel', $registration))->assertSessionHasErrors('cart');
        $this->assertSame(S::Disahkan, $registration->fresh()->status);

        $this->travelTo('2027-01-23 07:59:00');
        $this->get($registration->publicUrl())->assertSee('Boleh dibatalkan sehingga Sabtu, 23 Januari, 8.00 pagi');
        $this->post(URL::signedRoute('registrations.cancel', $registration));
        $this->assertSame(S::Dibatalkan, $registration->fresh()->status);
    }

    public function test_paid_registration(): void
    {
        $event = $this->event(['fee_sen' => 2000, 'capacity' => 1]);
        Http::fake(['*' => Http::response(status: 404)]);
        $response = $this->register($event, 'a@example.com')->assertRedirectContains('/bayar');
        $registration = $this->latest();
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('value="20.00"', false)->assertSee("Yuran program {$registration->number}");
        Mail::assertNothingQueued();

        $this->pay($registration, status: 'false');
        $this->assertSame(S::MenungguBayaran, $registration->fresh()->status);
        $this->pay($registration)->assertOk();
        $this->pay($registration)->assertOk();
        $this->assertSame([S::Disahkan, 2], [$registration->fresh()->status, $registration->payments()->count()]);
        Mail::assertQueued(RegistrationUpdate::class, 1);
        $this->get($registration->publicUrl())->assertDontSee('Batalkan pendaftaran');
        $this->post(URL::signedRoute('registrations.cancel', $registration))->assertSessionHasErrors('cart');
    }

    public function test_paid_event_needs_securepay(): void
    {
        config(['services.securepay.uid' => null]);
        $this->register($this->event(['fee_sen' => 2000]), 'a@example.com')->assertSessionHasErrors('cart');
        $this->assertSame(0, Registration::count());
    }

    public function test_unpaid_seat_expires_and_goes_to_the_next_person(): void
    {
        Http::fake(['*' => Http::response(status: 404)]);
        $event = $this->event(['fee_sen' => 2000, 'capacity' => 1]);
        $this->register($event, 'a@example.com');
        $this->register($event, 'b@example.com');
        [$a, $b] = Registration::orderBy('id')->get()->all();

        $this->travel(31)->minutes();
        $this->artisan('orders:settle')->assertSuccessful();
        $this->assertSame([S::Luput, S::MenungguBayaran], [$a->fresh()->status, $b->fresh()->status]);
        $this->assertEqualsWithDelta(24, now()->diffInHours($b->fresh()->expires_at), 0.1);

        $this->pay($a); // lewat, dan tempatnya sudah diambil
        $this->assertSame(S::PerluSemakan, $a->fresh()->status);
        $this->pay($b);
        $this->assertSame(S::Disahkan, $b->fresh()->status);
    }

    public function test_late_payment_is_accepted_while_a_seat_is_free_but_wrong_amount_is_reviewed(): void
    {
        Http::fake(['*' => Http::response(status: 404)]);
        $event = $this->event(['fee_sen' => 2000]);
        $this->register($event, 'a@example.com');
        $late = $this->latest();
        $this->travel(31)->minutes();
        $this->artisan('orders:settle');
        $this->assertSame(S::Luput, $late->fresh()->status);
        $this->pay($late);
        $this->assertSame(S::Disahkan, $late->fresh()->status);

        $this->register($event, 'b@example.com');
        $this->pay($this->latest(), '1.00');
        $this->assertSame(S::PerluSemakan, $this->latest()->status);
    }

    public function test_return_and_settle_recover_a_lost_callback(): void
    {
        $this->register($this->event(['fee_sen' => 2000]), 'a@example.com');
        $registration = $this->latest();
        Http::fake(['*/payments/status/*' => Http::response(['order_number' => $registration->number, 'payment_status' => true, 'transaction_amount' => '20.00'])]);
        $payload = ['order_number' => $registration->number, 'payment_status' => 'true'];
        $this->post('/securepay/return', $payload + ['checksum' => app(SecurePay::class)->signCallback($payload)])->assertRedirect($registration->publicUrl());
        $this->assertSame(S::Disahkan, $registration->fresh()->status);
    }

    public function test_registration_closes(): void
    {
        $closed = $this->event(['registration_closes_at' => now()->subHour()]);
        $open = $this->event(['slug' => 'terbuka', 'takes_registration' => false]);
        $past = $this->event(['slug' => 'lama', 'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour()]);
        foreach ([$closed, $open, $past] as $event) {
            $this->register($event, 'a@example.com')->assertSessionHasErrors('cart');
            $this->get("/aktiviti/{$event->slug}")->assertOk()->assertDontSee('name="email"', false);
        }
    }

    public function test_cancelled_event_flags_paid_people_for_refund(): void
    {
        $event = $this->event(['fee_sen' => 2000]);
        $this->register($event, 'a@example.com');
        $this->pay($paid = $this->latest());
        $this->register($event, 'b@example.com');
        $unpaid = $this->latest();

        app(ManageRegistration::class)->cancelEvent($event);
        $this->assertSame([S::PerluSemakan, S::Dibatalkan], [$paid->fresh()->status, $unpaid->fresh()->status]);
        $this->pay($unpaid); // bayaran yang sudah dalam perjalanan
        $this->assertSame(S::PerluSemakan, $unpaid->fresh()->status);
        $this->get($paid->publicUrl())->assertOk()->assertSee('dipulangkan');
        $this->get('/aktiviti/kuliah')->assertSee('dibatalkan');
    }

    public function test_reminder_is_sent_once(): void
    {
        $event = $this->event(['capacity' => 1]);
        $this->register($event, 'a@example.com');
        $this->register($event, 'b@example.com'); // menunggu: tiada peringatan
        Mail::fake();
        $this->artisan('events:remind');
        Mail::assertNothingQueued();
        $this->travelTo('2027-01-23 09:00');
        $this->artisan('events:remind');
        $this->artisan('events:remind');
        Mail::assertQueued(RegistrationUpdate::class, 1);
        Mail::assertQueued(RegistrationUpdate::class, fn ($mail) => $mail->reminder && $mail->hasTo('a@example.com'));
    }

    public function test_every_status_page_and_email_renders(): void
    {
        $event = $this->event(['fee_sen' => 2000, 'is_online' => true, 'online_url' => 'https://meet.example.com/rahsia']);
        $this->register($event, 'a@example.com');
        $registration = $this->latest();
        foreach ([null, now()] as $cancelled) {
            $event->update(['cancelled_at' => $cancelled]);
            foreach (S::cases() as $status) {
                $registration->update(['status' => $status]);
                $registration = $registration->fresh();
                $page = $this->get($registration->publicUrl())->assertOk();
                $mail = new RegistrationUpdate($registration);
                $this->assertNotEmpty($mail->envelope()->subject);
                $this->assertSame($status === S::Disahkan && ! $cancelled, str_contains($mail->render(), 'meet.example.com'), $status->value);
                $cancelled ? $mail->assertDontSeeInHtml('sila batalkan') : null;
                $status === S::Disahkan ?: $page->assertDontSee('meet.example.com');
            }
        }
    }

    public function test_paid_registration_has_a_receipt_but_a_free_one_does_not(): void
    {
        $this->register($this->event(['fee_sen' => 2000, 'slug' => 'berbayar']), 'a@example.com');
        $paid = $this->latest();
        $this->get($paid->receiptUrl())->assertNotFound();
        $this->get($paid->publicUrl())->assertSee('Bayaran belum diterima')->assertSee(route('registrations.pay', $paid, false));
        $paid->update(['status' => S::Disahkan, 'paid_at' => now()]);
        $this->assertStringStartsWith('%PDF', $this->get($paid->receiptUrl())->assertOk()->getContent());
        $this->get($paid->publicUrl())->assertSee('Muat turun resit');

        $paid->update(['total_sen' => 0, 'paid_at' => null]);
        $this->get($paid->receiptUrl())->assertNotFound();
    }

    public function test_weekly_series_can_be_extended_without_duplicates(): void
    {
        $event = $this->event(['registration_closes_at' => '2027-01-23 20:00']);
        $this->assertSame(3, app(RepeatEvent::class)->handle($event, 3));
        $this->assertSame(1, app(RepeatEvent::class)->handle($event->fresh(), 4));
        $last = Event::latest('starts_at')->first();
        $this->assertSame(['2027-02-21 08:00', '2027-02-20 20:00', 'kuliah-2027-02-21'], [$last->starts_at->format('Y-m-d H:i'), $last->registration_closes_at->format('Y-m-d H:i'), $last->slug]);
    }

    public function test_coordinator_manages_an_event(): void
    {
        $this->as(Role::Penyelaras);
        $form = Livewire::test(CreateEvent::class)->fillForm(['title' => 'Kelas', 'slug' => 'kelas', 'type' => 'kelas', 'starts_at' => '2027-02-01 09:00', 'ends_at' => '2027-02-01 08:00', 'fee_sen' => '20', 'capacity' => 1]);
        $form->call('create')->assertHasFormErrors(['ends_at']);
        $form->fillForm(['ends_at' => '2027-02-01 12:00', 'published_at' => now()->subMinute()])->call('create')->assertHasNoFormErrors();
        $event = Event::where('slug', 'kelas')->first();
        $this->assertSame(2000, $event->fee_sen);

        $event->update(['fee_sen' => 0]);
        $this->register($event, 'a@example.com');
        $this->register($event, 'b@example.com');
        [$a, $b] = Registration::orderBy('id')->get()->all();

        Livewire::test(EditEvent::class, ['record' => $event->id])->fillForm(['capacity' => 2])->call('save')->assertHasNoFormErrors();
        $this->assertSame(S::Disahkan, $b->fresh()->status); // had ditambah, giliran bergerak

        $people = fn () => Livewire::test(RegistrationsRelationManager::class, ['ownerRecord' => $event->fresh(), 'pageClass' => EditEvent::class]);
        $people()->assertCanSeeTableRecords([$a, $b])->callTableAction('attend', $a)->callTableAction('cancel', $b, ['note' => 'Minta batal']);
        $this->assertNotNull($a->fresh()->attended_at);
        $this->assertSame(S::Dibatalkan, $b->fresh()->status);
        $people()->callTableAction('export')->assertFileDownloaded('peserta-kelas.csv');

        Livewire::test(EditEvent::class, ['record' => $event->id])->callAction('repeat', ['weeks' => 2])->callAction('cancel');
        $this->assertNotNull($event->fresh()->cancelled_at);
        $this->assertSame(2, Event::where('series_id', $event->fresh()->series_id)->whereNull('cancelled_at')->count());
    }

    public function test_csv_is_safe_for_excel(): void
    {
        $event = $this->event();
        $this->register($event, 'a@example.com', ['name' => '=HYPERLINK("x")']);
        ob_start();
        ParticipantCsv::download($event)->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+60", $csv);
    }

    public function test_demo_data_still_seeds(): void
    {
        $this->seed(DemoSeeder::class);
        $this->get('/aktiviti')->assertOk()->assertSee('Contoh');
    }
}
