<?php

namespace App\Actions;

use App\Enums\DeliveryStatus as D;
use App\Enums\NewsletterStatus as N;
use App\Mail\NewsletterMail;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Buletin dihantar sedikit demi sedikit, kerana hosting mengehadkan emel setiap jam dan resit pembeli berkongsi had itu. */
final class SendNewsletter
{
    private const PER_RUN = 10;

    private const MAX_ATTEMPTS = 3;

    /** Senarai penerima dibekukan di sini. Pulangkan bilangannya. */
    public function start(Newsletter $newsletter): int
    {
        return DB::transaction(function () use ($newsletter): int {
            $newsletter = Newsletter::lockForUpdate()->findOrFail($newsletter->id);

            if ($newsletter->status !== N::Draf) {
                return 0; // butang ditekan dua kali
            }

            $people = Contact::subscribed()->groupBy('email')->selectRaw('?, min(id)', [$newsletter->id]);
            $total = NewsletterDelivery::query()->insertUsing(['newsletter_id', 'contact_id'], $people);

            if ($total > 0) {
                $newsletter->update(['status' => N::Menghantar, 'started_at' => now()]);
            }

            return $total;
        });
    }

    public function stop(Newsletter $newsletter): void
    {
        $newsletter->update(['status' => N::Dihentikan]);
    }

    public function resume(Newsletter $newsletter): void
    {
        $newsletter->update(['status' => N::Menghantar, 'paused_until' => null]);
    }

    public function retryFailed(Newsletter $newsletter): void
    {
        $newsletter->deliveries()->where('status', D::Gagal)->update(['status' => D::Menunggu, 'attempts' => 0, 'attempted_at' => null, 'error' => null]);
        $this->resume($newsletter);
    }

    /** Dipanggil setiap minit oleh newsletter:send. */
    public function run(): void
    {
        NewsletterDelivery::where('status', D::Menghantar)->where('attempted_at', '<', now()->subMinutes(10))
            ->update(['status' => D::Gagal, 'error' => 'Terputus semasa menghantar. Emel ini mungkin sudah sampai.']);

        $left = min(self::PER_RUN, config('shop.newsletter_per_hour') - NewsletterDelivery::where('attempted_at', '>', now()->subHour())->count());

        foreach (Newsletter::where('status', N::Menghantar)->orderBy('started_at')->get() as $newsletter) {
            if ($newsletter->paused_until?->isFuture()) {
                continue;
            }

            if ($left > 0) {
                $left -= $this->batch($newsletter, $left);
            }

            $this->finish($newsletter);
        }
    }

    private function batch(Newsletter $newsletter, int $limit): int
    {
        $deliveries = $newsletter->deliveries()->with('contact')
            ->where('status', D::Menunggu)
            ->where(fn ($query) => $query->whereNull('attempted_at')->orWhere('attempted_at', '<', now()->subHour()))
            ->orderBy('attempts')->orderBy('id')->limit($limit)->get();
        $used = $failedInRow = 0;

        foreach ($deliveries as $delivery) {
            if ($newsletter->fresh()->status !== N::Menghantar) {
                break; // dihentikan oleh Pemilik
            }

            if (! $delivery->contact->isSubscribed()) {
                $delivery->update(['status' => D::Dilangkau]);

                continue;
            }

            // Ditanda sebelum dihantar: jika proses terputus, emel tidak dihantar dua kali.
            $delivery->update(['status' => D::Menghantar, 'attempts' => $delivery->attempts + 1, 'attempted_at' => now()]);
            $used++;

            try {
                Mail::to($delivery->contact->email)->send(new NewsletterMail($newsletter, $delivery->contact));
                $delivery->update(['status' => D::Dihantar, 'error' => null]);
                $failedInRow = 0;
            } catch (Throwable $error) {
                $delivery->update([
                    'status' => $delivery->attempts >= self::MAX_ATTEMPTS ? D::Gagal : D::Menunggu,
                    'error' => Str::limit($error->getMessage(), 250, ''),
                ]);

                // Tiga berturut-turut biasanya bermakna server emel atau had hosting, bukan alamat yang salah.
                if (++$failedInRow === 3) {
                    $newsletter->update(['paused_until' => now()->addMinutes(30)]);
                    report($error);

                    break;
                }
            }
        }

        return $used;
    }

    private function finish(Newsletter $newsletter): void
    {
        if (! $newsletter->deliveries()->whereIn('status', [D::Menunggu, D::Menghantar])->exists()) {
            Newsletter::whereKey($newsletter->id)->where('status', N::Menghantar)->first()?->update(['status' => N::Selesai, 'finished_at' => now()]);
        }
    }
}
