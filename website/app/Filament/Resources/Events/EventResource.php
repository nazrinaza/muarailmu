<?php

namespace App\Filament\Resources\Events;

use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Filament\Support\Ringgit;
use App\Models\Event;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $modelLabel = 'program';

    protected static ?string $pluralModelLabel = 'Program';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        $registers = fn (Get $get): bool => (bool) $get('takes_registration');

        return $schema->columns(3)->components([
            Section::make('Maklumat program')->columnSpan(2)->columns(2)->schema([
                TextInput::make('title')->label('Tajuk')->required()->maxLength(255)->columnSpanFull()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->label('Alamat URL')->required()->alphaDash()->unique()->maxLength(255)
                    ->helperText('Elakkan menukarnya selepas program diterbitkan: pautan lama akan rosak.'),
                Select::make('type')->label('Jenis')->options(EventType::class)->required()->default(EventType::Kuliah->value),
                DateTimePicker::make('starts_at')->label('Mula')->required()->seconds(false),
                DateTimePicker::make('ends_at')->label('Tamat')->required()->seconds(false)->after('starts_at'),
                TextInput::make('speaker')->label('Penyampai')->maxLength(255)->columnSpanFull(),
                Toggle::make('is_online')->label('Dalam talian')->live()->columnSpanFull(),
                TextInput::make('venue')->label('Tempat')->maxLength(255)->hidden(fn (Get $get) => $get('is_online')),
                TextInput::make('address')->label('Alamat')->maxLength(255)->hidden(fn (Get $get) => $get('is_online')),
                TextInput::make('online_url')->label('Pautan mesyuarat')->url()->maxLength(500)->columnSpanFull()->visible(fn (Get $get) => $get('is_online'))
                    ->helperText('Tidak dipaparkan di laman. Hanya peserta yang disahkan menerimanya.'),
                Textarea::make('description')->label('Penerangan')->rows(8)->columnSpanFull(),
            ]),
            Section::make('Pendaftaran dan paparan')->columnSpan(1)->schema([
                DateTimePicker::make('published_at')->label('Diterbitkan pada')->seconds(false)->helperText('Kosongkan untuk menyimpan sebagai draf.'),
                Toggle::make('takes_registration')->label('Perlu mendaftar')->default(true)->live()->helperText('Matikan untuk program yang terbuka kepada semua.'),
                TextInput::make('capacity')->label('Had peserta')->integer()->minValue(1)->maxValue(100000)->placeholder('Tiada had')->visible($registers)
                    ->helperText('Pendaftaran selepas had ini masuk ke senarai menunggu.'),
                Ringgit::input('fee_sen')->label('Yuran seorang')->default('0')->required()->visible($registers)->helperText('0 untuk percuma. Perubahan tidak menjejaskan peserta yang sudah mendaftar.'),
                DateTimePicker::make('registration_closes_at')->label('Tutup pendaftaran')->seconds(false)->beforeOrEqual('starts_at')->visible($registers)->helperText('Kosongkan untuk tutup apabila program bermula.'),
                FileUpload::make('poster_path')->label('Poster')->image()->disk('public')->directory('events')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->modifyQueryUsing(fn (Builder $query) => $query->withSeats()->withCount(['registrations as waiting' => fn ($query) => $query->where('status', RegistrationStatus::SenaraiMenunggu)]))
            ->columns([
                TextColumn::make('title')->label('Tajuk')->searchable()->wrap()->description(fn (Event $record) => $record->type->getLabel()),
                TextColumn::make('starts_at')->label('Mula')->dateTime('D, j M Y, g:i A')->sortable(),
                TextColumn::make('seats_taken')->label('Peserta')->formatStateUsing(fn (Event $record) => ! $record->takes_registration ? 'Terbuka' : $record->seats_taken.($record->capacity ? " / {$record->capacity}" : ''))
                    ->description(fn (Event $record) => $record->waiting ? "{$record->waiting} menunggu" : null),
                TextColumn::make('fee_sen')->label('Yuran')->formatStateUsing(fn (int $state) => $state ? Ringgit::format($state) : 'Percuma'),
                TextColumn::make('keadaan')->label('Status')->badge()
                    ->state(fn (Event $record) => match (true) {
                        $record->cancelled_at !== null => 'Dibatalkan',
                        $record->ends_at->isPast() => 'Tamat',
                        $record->published_at === null => 'Draf',
                        $record->published_at->isFuture() => 'Berjadual',
                        default => 'Terbit',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'Dibatalkan' => 'danger', 'Terbit' => 'success', default => 'gray'
                    }),
            ])
            ->filters([
                Filter::make('upcoming')->label('Belum tamat')->default()->query(fn (Builder $query) => $query->where('ends_at', '>=', now())),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\RegistrationsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
