<?php

namespace App\Filament\Resources\Newsletters;

use App\Actions\SendNewsletter;
use App\Enums\NewsletterStatus as N;
use App\Mail\NewsletterMail;
use App\Models\Contact;
use App\Models\Newsletter;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class NewsletterActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        $done = fn (string $title) => Notification::make()->success()->title($title)->send();

        return [
            Action::make('preview')->label('Pratonton')->color('gray')->url(fn (Newsletter $record) => route('newsletter.preview', $record), shouldOpenInNewTab: true),

            Action::make('test')->label('Hantar ujian')->color('gray')->authorize('update')->requiresConfirmation()
                ->modalDescription(fn () => 'Satu emel ujian dihantar kepada '.auth()->user()->email.' sahaja. Versi yang sudah disimpan digunakan.')
                ->action(function (Newsletter $record) use ($done): void {
                    try {
                        Mail::to(auth()->user()->email)->send(new NewsletterMail($record));
                        $done('Emel ujian dihantar');
                    } catch (Throwable $error) {
                        report($error);
                        Notification::make()->danger()->title('Emel ujian gagal dihantar')->body('Semak tetapan emel server.')->send();
                    }
                }),

            Action::make('send')->label('Hantar buletin')->authorize('send')->requiresConfirmation()
                ->visible(fn (Newsletter $record) => $record->status === N::Draf)
                ->modalHeading('Hantar kepada semua pelanggan?')
                ->modalDescription(fn () => self::summary())
                ->modalSubmitActionLabel('Ya, hantar')
                ->action(function (Newsletter $record) use ($done): void {
                    $total = app(SendNewsletter::class)->start($record);
                    $total > 0
                        ? $done("Buletin sedang dihantar kepada {$total} pelanggan")
                        : Notification::make()->warning()->title('Buletin tidak dihantar')->body('Tiada pelanggan, atau ia sudah dihantar.')->send();
                }),

            Action::make('stop')->label('Hentikan')->color('danger')->authorize('send')->requiresConfirmation()
                ->visible(fn (Newsletter $record) => $record->status === N::Menghantar)
                ->modalDescription('Emel yang sudah dihantar tidak boleh ditarik balik. Baki penerima tidak akan menerimanya, melainkan anda menekan Sambung.')
                ->action(fn (Newsletter $record) => app(SendNewsletter::class)->stop($record)),

            Action::make('resume')->label('Sambung')->authorize('send')->requiresConfirmation()
                ->visible(fn (Newsletter $record) => $record->status === N::Dihentikan)
                ->modalDescription('Baki penerima akan menerima buletin ini.')
                ->action(fn (Newsletter $record) => app(SendNewsletter::class)->resume($record)),

            Action::make('retry')->label('Cuba semula yang gagal')->color('gray')->authorize('send')->requiresConfirmation()
                ->visible(fn (Newsletter $record) => $record->status === N::Selesai && $record->failures() > 0)
                ->action(fn (Newsletter $record) => app(SendNewsletter::class)->retryFailed($record)),
        ];
    }

    private static function summary(): string
    {
        $total = Contact::subscribed()->distinct()->count('email');
        $rate = max(1, (int) config('shop.newsletter_per_hour'));

        return "{$total} pelanggan akan menerimanya, pada kadar {$rate} emel sejam (".($total <= $rate ? 'siap dalam sejam' : 'kira-kira '.ceil($total / $rate).' jam').'). Emel yang sudah dihantar tidak boleh ditarik balik.';
    }
}
