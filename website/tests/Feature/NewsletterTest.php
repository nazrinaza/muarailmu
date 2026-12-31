<?php

namespace Tests\Feature;

use App\Actions\SendNewsletter;
use App\Enums\DeliveryStatus as D;
use App\Enums\NewsletterStatus as N;
use App\Enums\Role;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Filament\Resources\Newsletters\Pages\EditNewsletter;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Mail\NewsletterConfirm;
use App\Mail\NewsletterMail;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    private function subscribers(int $count): void
    {
        foreach (range(1, $count) as $i) {
            Contact::create(['email' => "p{$i}@example.com", 'marketing_consent_at' => now()]);
        }
    }

    private function letter(): Newsletter
    {
        return Newsletter::create(['subject' => 'Kitab baharu', 'preheader' => 'Ayat pembuka', 'body' => '<p>Salam</p>']);
    }

    private function started(int $subscribers): Newsletter
    {
        $this->subscribers($subscribers);
        app(SendNewsletter::class)->start($letter = $this->letter());

        return $letter->refresh();
    }

    private function as(Role $role): User
    {
        $user = User::create(['name' => 'Staf', 'email' => $role->value.'@example.com', 'password' => 'rahsia-ujian', 'role' => $role]);
        $this->actingAs($user);

        return $user;
    }

    private function tally(Newsletter $letter, D $status): int
    {
        return $letter->deliveries()->where('status', $status)->count();
    }

    private function confirmUrl(string $email): string
    {
        $data = (new NewsletterConfirm($email))->content()->with;

        return $data['confirmUrl'];
    }

    public function test_nothing_is_stored_until_the_email_owner_presses_confirm(): void
    {
        Mail::fake();
        $this->from('/artikel')->post('/buletin', ['buletin_emel' => ' Ali@Example.com '])->assertRedirect('/artikel#buletin')->assertSessionHas('buletin');
        Mail::assertQueued(NewsletterConfirm::class, fn ($mail) => $mail->hasTo('ali@example.com'));
        $this->assertSame(0, Contact::count());

        $url = $this->confirmUrl('ali@example.com');
        $this->assertStringNotContainsString('ali', $url);
        $this->get($url)->assertOk()->assertSee('Sahkan langganan');
        $this->assertSame(0, Contact::count(), 'Penapis emel yang membuka pautan tidak boleh melanggan.');

        $this->post($url)->assertOk()->assertSee('Langganan disahkan');
        $this->post($url)->assertOk();
        $this->assertSame(1, Contact::subscribed()->where('email', 'ali@example.com')->count());

        $this->travel(8)->days();
        $this->post($url)->assertSee('tidak sah lagi');
        $this->post('/buletin/sahkan?siapa=palsu')->assertOk()->assertSee('tidak sah lagi');
    }

    public function test_form_does_not_reveal_subscribers_or_flood_an_inbox(): void
    {
        Mail::fake();
        $this->subscribers(1);
        $known = $this->post('/buletin', ['buletin_emel' => 'p1@example.com'])->getSession()->get('buletin');
        $new = $this->post('/buletin', ['buletin_emel' => 'baru@example.com'])->getSession()->get('buletin');
        $this->post('/buletin', ['buletin_emel' => 'baru@example.com']);
        $this->post('/buletin', ['buletin_emel' => 'bot@example.com', 'laman_web' => 'x']);

        $this->assertSame($known, $new);
        Mail::assertQueuedCount(1);
        $this->post('/buletin', ['buletin_emel' => ['a']])->assertSessionHasErrorsIn('buletin', 'buletin_emel');
        $this->post('/buletin', ['buletin_emel' => 'x@example.com'])->assertStatus(429);
    }

    public function test_unsubscribe_needs_a_signature_and_a_button(): void
    {
        $this->subscribers(1);
        $contact = Contact::first();
        $twin = Contact::create(['email' => $contact->email, 'marketing_consent_at' => now()]);
        $url = $contact->unsubscribeUrl();

        $this->post("/buletin/berhenti/{$contact->id}")->assertForbidden();
        $this->get($url)->assertOk()->assertSee('Ya, berhenti melanggan');
        $this->assertTrue($contact->refresh()->isSubscribed());

        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk()->assertSee('sudah berhenti');
        $this->assertFalse($contact->refresh()->isSubscribed());
        $this->assertFalse($twin->refresh()->isSubscribed());

        $contact->subscribe();
        $this->assertTrue($contact->refresh()->isSubscribed());
    }

    public function test_later_purchase_completes_a_subscriber_without_overwriting(): void
    {
        $this->subscribers(1);
        Contact::match('Ali', 'p1@example.com', '+60123456789');
        $contact = Contact::match('Orang lain', 'p1@example.com', '+60199999999');

        $this->assertSame(['Ali', '+60123456789', 1], [$contact->name, $contact->phone, Contact::count()]);
        $this->assertTrue($contact->isSubscribed());
    }

    public function test_letter_goes_once_to_each_subscriber_and_respects_the_hourly_limit(): void
    {
        Mail::fake();
        config(['shop.newsletter_per_hour' => 12]);
        Contact::create(['email' => 'tidak@example.com']);
        Contact::create(['email' => 'henti@example.com', 'marketing_consent_at' => now(), 'unsubscribed_at' => now()]);
        Contact::create(['email' => 'p1@example.com', 'marketing_consent_at' => now()]); // profil berganda
        $letter = $this->started(14);
        $this->assertSame(14, $letter->deliveries()->count());
        $this->assertSame(0, app(SendNewsletter::class)->start($letter), 'Klik kedua tidak menghantar semula.');

        $this->artisan('newsletter:send');
        $this->assertSame(10, $this->tally($letter, D::Dihantar));
        $this->artisan('newsletter:send');
        $this->artisan('newsletter:send');
        $this->assertSame(12, $this->tally($letter, D::Dihantar));
        $this->assertSame(N::Menghantar, $letter->refresh()->status);

        $this->travel(61)->minutes();
        $gone = $letter->deliveries()->where('status', D::Menunggu)->first()->contact;
        $gone->unsubscribe();
        $this->artisan('newsletter:send');
        $this->assertSame([13, 1], [$this->tally($letter, D::Dihantar), $this->tally($letter, D::Dilangkau)]);
        $this->assertSame(N::Selesai, $letter->refresh()->status);
        Mail::assertSentCount(13);
        Mail::assertNotSent(NewsletterMail::class, fn ($mail) => $mail->hasTo('tidak@example.com') || $mail->hasTo('henti@example.com') || $mail->hasTo($gone->email));
    }

    public function test_mail_server_failure_pauses_then_retries(): void
    {
        $letter = $this->started(5);
        $real = Mail::getFacadeRoot();
        Mail::shouldReceive('to->send')->times(3)->andThrow(new RuntimeException('550 had emel sejam'));
        $this->artisan('newsletter:send');
        $this->artisan('newsletter:send');
        $this->assertTrue($letter->refresh()->paused_until->isFuture());
        $this->assertSame(5, $this->tally($letter, D::Menunggu));

        Mail::swap($real);
        Mail::fake();
        $this->travel(61)->minutes();
        $this->artisan('newsletter:send');
        $this->assertSame([5, N::Selesai], [$this->tally($letter, D::Dihantar), $letter->refresh()->status]);
    }

    public function test_one_bad_address_fails_after_three_attempts_and_can_be_retried(): void
    {
        $letter = $this->started(1);
        $real = Mail::getFacadeRoot();
        Mail::shouldReceive('to->send')->times(3)->andThrow(new RuntimeException('alamat salah'));
        foreach (range(1, 4) as $hour) {
            $this->artisan('newsletter:send');
            $this->artisan('newsletter:send');
            $this->travel(61)->minutes();
        }
        $this->assertSame([1, N::Selesai], [$letter->failures(), $letter->refresh()->status]);

        Mail::swap($real);
        Mail::fake();
        app(SendNewsletter::class)->retryFailed($letter);
        $this->artisan('newsletter:send');
        $this->assertSame([0, 1], [$letter->failures(), $this->tally($letter, D::Dihantar)]);
    }

    public function test_interrupted_email_is_never_sent_twice_by_itself(): void
    {
        Mail::fake();
        $letter = $this->started(1);
        NewsletterDelivery::query()->update(['status' => D::Menghantar, 'attempted_at' => now()]);
        $this->artisan('newsletter:send');
        $this->assertSame(N::Menghantar, $letter->refresh()->status);

        $this->travel(11)->minutes();
        $this->artisan('newsletter:send');
        $this->assertSame([1, N::Selesai], [$letter->failures(), $letter->refresh()->status]);
        Mail::assertNothingSent();
    }

    public function test_email_has_safe_body_absolute_links_and_one_click_unsubscribe(): void
    {
        $this->subscribers(1);
        $letter = $this->letter();
        $letter->update(['body' => "<h2>Tajuk</h2>\n\n<p>Baca <a href=\"/kitab/x\">kitab</a> *bintang* &amp; lagi</p><script>jahat()</script><img src=x><ul><li>Satu</li></ul>"]);
        $mail = new NewsletterMail($letter, $contact = Contact::first());

        $mail->assertSeeInHtml('href="'.rtrim(config('app.url'), '/').'/kitab/x"', false);
        $mail->assertSeeInHtml('*bintang*');
        $mail->assertDontSeeInHtml('jahat');
        $mail->assertSeeInText('kitab ('.rtrim(config('app.url'), '/').'/kitab/x) *bintang* & lagi');
        $mail->assertSeeInText('- Satu');
        $mail->assertDontSeeInText('<p>');
        $mail->assertSeeInText($contact->unsubscribeUrl());
        $this->assertSame("<{$contact->unsubscribeUrl()}>", $mail->headers()->text['List-Unsubscribe']);
        $this->assertTrue(URL::hasValidSignature(request()->create($contact->unsubscribeUrl())));

        $test = new NewsletterMail($letter);
        $test->assertHasSubject('[Ujian] Kitab baharu');
        $test->assertSeeInHtml('Ini emel ujian');
        $this->assertSame([], $test->headers()->text);
    }

    public function test_editor_writes_but_only_the_owner_sends(): void
    {
        Mail::fake();
        $this->subscribers(2);
        $letter = $this->letter();
        $editor = $this->as(Role::Editor);
        Livewire::test(ListNewsletters::class)->assertSee('2 pelanggan aktif')->assertTableActionHidden('send', $letter)
            ->callTableAction('test', $letter);
        Mail::assertSent(NewsletterMail::class, fn ($mail) => $mail->hasTo($editor->email));
        Livewire::test(EditNewsletter::class, ['record' => $letter->id])->assertActionDoesNotExist('send');

        $this->as(Role::Pemilik);
        Livewire::test(ListNewsletters::class)->callTableAction('send', $letter);
        $this->assertSame(N::Menghantar, $letter->refresh()->status);
        $this->get("/admin/newsletters/{$letter->id}/edit")->assertForbidden();

        Livewire::test(ListNewsletters::class)->callTableAction('stop', $letter);
        $this->artisan('newsletter:send');
        $this->assertSame(0, $this->tally($letter, D::Dihantar));
        Livewire::test(ListNewsletters::class)->callTableAction('resume', $letter->refresh());
        $this->artisan('newsletter:send');
        $this->assertSame(2, $this->tally($letter, D::Dihantar));

        Livewire::test(ListContacts::class)->assertSee('Pelanggan buletin')->callTableAction('unsubscribe', Contact::first());
        $this->assertSame(1, Contact::subscribed()->count());
    }

    public function test_import_keeps_consent_dates_and_respects_unsubscribes(): void
    {
        Contact::create(['email' => 'henti@example.com', 'marketing_consent_at' => now(), 'unsubscribed_at' => now()]);
        $file = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($file, "emel,tarikh,persetujuan\na@example.com,\"2026-12-31 14:00:00\",x\nhenti@example.com,\"2026-12-31 14:00:00\",x\ntanpa@example.com,,x\nrosak,\"2026-12-31 14:00:00\",x\n");

        $this->artisan('newsletter:import', ['file' => $file])->expectsOutputToContain('1 dibawa masuk, 3 dilangkau')->assertSuccessful();
        $this->artisan('newsletter:import', ['file' => $file])->expectsOutputToContain('0 dibawa masuk')->assertSuccessful();
        $this->assertSame('2026-12-31 14:00:00', Contact::subscribed()->sole()->marketing_consent_at->toDateTimeString());

        $this->app['env'] = 'staging';
        $this->artisan('newsletter:import', ['file' => $file])->assertFailed();
        unlink($file);
    }

    public function test_form_is_on_home_and_article_pages_only(): void
    {
        $this->get('/')->assertSee('id="buletin"', false);
        $this->get('/artikel')->assertSee('id="buletin"', false);
        $this->get('/troli')->assertDontSee('id="buletin"', false);
    }
}
