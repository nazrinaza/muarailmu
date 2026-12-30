<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Actions\ManageRegistration;
use App\Enums\RegistrationStatus as S;
use App\Filament\Support\Attempt;
use App\Filament\Support\ParticipantCsv;
use App\Filament\Support\Ringgit;
use App\Models\Registration;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Peserta';

    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        $note = fn (string $label) => [Textarea::make('note')->label($label)->required()->maxLength(500)];

        return $table
            ->modelLabel('peserta')->pluralModelLabel('peserta')
            ->recordTitleAttribute('name')
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(['name', 'email', 'phone', 'number'])->sortable()->description(fn (Registration $record) => $record->number),
                TextColumn::make('phone')->label('Telefon')->copyable()->description(fn (Registration $record) => $record->email),
                TextColumn::make('status')->badge()->tooltip(fn (Registration $record) => $record->staff_note),
                TextColumn::make('total_sen')->label('Yuran')->formatStateUsing(fn (int $state) => $state ? Ringgit::format($state) : 'Percuma')
                    ->description(fn (Registration $record) => $record->paid_at ? 'Dibayar '.$record->paid_at->translatedFormat('j M') : null),
                TextColumn::make('attended_at')->label('Hadir')->dateTime('g:i A')->placeholder('Belum'),
            ])
            ->filters([SelectFilter::make('status')->multiple()->options(S::class)])
            ->headerActions([
                Action::make('export')->label('Muat turun CSV')->color('gray')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => ParticipantCsv::download($this->getOwnerRecord())),
            ])
            ->recordActions([
                Action::make('attend')->label(fn (Registration $record) => $record->attended_at ? 'Batal hadir' : 'Hadir')->authorize('update')
                    ->icon('heroicon-o-check')->visible(fn (Registration $record) => $record->status === S::Disahkan)
                    ->action(fn (Registration $record) => $record->update(['attended_at' => $record->attended_at ? null : now()])),
                ActionGroup::make([
                    Action::make('accept')->label('Terima pendaftaran')->authorize('update')->schema($note('Sebab'))
                        ->visible(fn (Registration $record) => $record->status === S::PerluSemakan && $this->getOwnerRecord()->cancelled_at === null)
                        ->modalDescription('Gunakan selepas anda mengesahkan jumlah yang diterima dalam SecurePay. Had peserta boleh terlebih.')
                        ->action(fn (Registration $record, array $data) => Attempt::run(fn () => app(ManageRegistration::class)->accept($record, $data['note']), 'Pendaftaran disahkan')),
                    Action::make('cancel')->label('Batalkan')->color('danger')->authorize('update')->schema($note('Sebab (tidak dihantar kepada peserta)'))
                        ->visible(fn (Registration $record) => $record->paid_at === null && in_array($record->status, S::active(), true))
                        ->modalDescription('Peserta menerima emel. Tempatnya diberi kepada orang seterusnya dalam senarai menunggu.')
                        ->action(fn (Registration $record, array $data) => Attempt::run(fn () => app(ManageRegistration::class)->cancelByStaff($record, $data['note']), 'Pendaftaran dibatalkan')),
                    Action::make('refund')->label('Rekod pemulangan')->color('danger')->authorize('update')->schema($note('Sebab dan rujukan pemulangan'))
                        ->visible(fn (Registration $record) => $record->paid_at !== null && in_array($record->status, [S::Disahkan, S::PerluSemakan], true))
                        ->modalDescription('Tindakan ini merekod sahaja dan melepaskan tempat. Pulangkan wang melalui SecurePay atau bank secara berasingan.')
                        ->action(fn (Registration $record, array $data) => Attempt::run(fn () => app(ManageRegistration::class)->refund($record, $data['note']), 'Pemulangan direkodkan')),
                ]),
            ])
            ->toolbarActions([
                BulkAction::make('attendAll')->label('Tandakan hadir')->icon('heroicon-o-check')->deselectRecordsAfterCompletion()
                    ->authorize(fn () => auth()->user()->managesEvents())
                    ->action(fn (Collection $records) => $records->where('status', S::Disahkan)->whereNull('attended_at')->each->update(['attended_at' => now()])),
            ]);
    }
}
