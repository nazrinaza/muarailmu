<?php

namespace App\Filament\Resources\Events\Pages;

use App\Actions\FillSeats;
use App\Actions\ManageRegistration;
use App\Actions\RepeatEvent;
use App\Enums\RegistrationStatus;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Support\Attempt;
use App\Mail\RegistrationUpdate;
use App\Models\Event;
use App\Models\Registration;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Mail;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        $running = fn (Event $record): bool => $record->cancelled_at === null && $record->ends_at->isFuture();

        return [
            Action::make('view')->label('Lihat di laman')->color('gray')->url(fn (Event $record) => route('events.show', $record->slug), shouldOpenInNewTab: true),
            ActionGroup::make([
                Action::make('repeat')->label('Ulang setiap minggu')->authorize('update')->icon('heroicon-o-arrow-path')
                    ->modalDescription('Setiap minggu menjadi program sendiri, dengan peserta sendiri. Simpan perubahan dahulu sebelum mengulang.')
                    ->schema([TextInput::make('weeks')->label('Berapa minggu lagi?')->integer()->required()->minValue(1)->maxValue(52)->default(4)])
                    ->action(function (Event $record, array $data): void {
                        $created = app(RepeatEvent::class)->handle($record->fresh(), (int) $data['weeks']);
                        Notification::make()->success()->title("{$created} program ditambah")->send();
                    }),
                Action::make('resend')->label('Emel semula butiran')->authorize('update')->icon('heroicon-o-envelope')->visible($running)
                    ->requiresConfirmation()->modalDescription('Hantar masa, tempat dan pautan terkini kepada semua peserta yang disahkan. Gunakan selepas menukar masa atau tempat.')
                    ->action(function (Event $record): void {
                        $people = $record->registrations()->where('status', RegistrationStatus::Disahkan)->get();
                        $people->each(fn (Registration $registration) => Mail::to($registration->email)->queue(new RegistrationUpdate($registration)));
                        Notification::make()->success()->title("Emel dihantar kepada {$people->count()} peserta")->send();
                    }),
                Action::make('cancel')->label('Batalkan program')->authorize('update')->icon('heroicon-o-x-circle')->color('danger')->visible($running)
                    ->requiresConfirmation()->modalDescription('Semua peserta menerima emel pembatalan. Yuran yang sudah dibayar perlu anda pulangkan secara berasingan. Tindakan ini tidak boleh diundur.')
                    ->action(fn (Event $record) => Attempt::run(fn () => app(ManageRegistration::class)->cancelEvent($record), 'Program dibatalkan')),
                DeleteAction::make(),
            ])->label('Tindakan')->button()->color('gray'),
        ];
    }

    /** Had peserta mungkin bertambah: beri tempat kepada senarai menunggu. */
    protected function afterSave(): void
    {
        app(FillSeats::class)->handle($this->record->id);
    }
}
