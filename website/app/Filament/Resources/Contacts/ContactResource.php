<?php

namespace App\Filament\Resources\Contacts;

use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Filament\Support\Ringgit;
use App\Models\Contact;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;

class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static ?string $modelLabel = 'pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(255),
            TextInput::make('email')->label('Emel')->email()->unique()->dehydrateStateUsing(fn (?string $state) => $state ? mb_strtolower($state) : null),
            TextInput::make('phone')->label('Telefon')->placeholder('+60123456789')->regex('/^\+60\d{8,10}$/'),
            Textarea::make('notes')->label('Nota staf')->rows(5),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->placeholder('Pelanggan buletin'),
                TextColumn::make('email')->label('Emel')->searchable()->copyable(),
                TextColumn::make('phone')->label('Telefon')->searchable()->copyable(),
                TextColumn::make('paid_orders')->label('Pesanan dibayar')->counts(['orders as paid_orders' => fn ($query) => $query->whereIn('status', OrderStatus::paid())]),
                TextColumn::make('spent')->label('Jumlah belian')->sum(['orders as spent' => fn ($query) => $query->whereIn('status', OrderStatus::paid())], 'total_sen')
                    ->formatStateUsing(fn ($state) => Ringgit::format((int) $state))->placeholder('RM0.00'),
                TextColumn::make('programs')->label('Program')->counts(['registrations as programs' => fn ($query) => $query->where('status', RegistrationStatus::Disahkan)]),
                TextColumn::make('marketing_consent_at')->label('Buletin')->placeholder('Tidak')
                    ->formatStateUsing(fn (Contact $record) => $record->isSubscribed() ? 'Sejak '.$record->marketing_consent_at->translatedFormat('j M Y') : 'Berhenti'),
            ])
            ->filters([Filter::make('subscribed')->label('Pelanggan buletin sahaja')->query(fn ($query) => $query->subscribed())])
            ->recordActions([
                Action::make('unsubscribe')->label('Hentikan buletin')->color('gray')->authorize('update')->requiresConfirmation()
                    ->visible(fn (Contact $record) => $record->isSubscribed())
                    ->modalDescription('Gunakan apabila pelanggan meminta berhenti. Hanya pelanggan sendiri boleh melanggan semula.')
                    ->action(fn (Contact $record) => $record->unsubscribe()),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContacts::route('/'),
            'create' => Pages\CreateContact::route('/create'),
            'edit' => Pages\EditContact::route('/{record}/edit'),
        ];
    }
}
