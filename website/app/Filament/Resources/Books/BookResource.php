<?php

namespace App\Filament\Resources\Books;

use App\Filament\Support\Ringgit;
use App\Models\Book;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class BookResource extends Resource
{
    protected static ?string $model = Book::class;

    protected static ?string $modelLabel = 'kitab';

    protected static ?string $pluralModelLabel = 'Kitab';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        $published = fn (Get $get): bool => filled($get('published_at'));

        return $schema->columns(3)->components([
            Section::make('Maklumat kitab')->columnSpan(2)->columns(2)->schema([
                TextInput::make('title')->label('Judul')->required()->maxLength(255)->columnSpanFull()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('title_ar')->label('Judul Arab')->maxLength(255)->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                TextInput::make('slug')->label('Alamat URL')->required()->alphaDash()->unique()->maxLength(255)
                    ->helperText('Elakkan menukarnya selepas kitab diterbitkan: pautan lama akan rosak.'),
                TextInput::make('author')->label('Penulis')->required()->default('Johari Mohd Som al-Muari'),
                TextInput::make('category')->label('Kategori')->maxLength(100)
                    ->datalist(fn () => Book::whereNotNull('category')->distinct()->pluck('category')->all()),
                TextInput::make('isbn')->label('ISBN')->unique()->maxLength(20),
                TextInput::make('pages')->label('Halaman')->integer()->minValue(1)->maxValue(5000),
                Textarea::make('synopsis')->label('Sinopsis')->rows(8)->columnSpanFull(),
            ]),
            Section::make('Jualan')->columnSpan(1)->schema([
                FileUpload::make('cover_path')->label('Kulit depan')->image()->disk('public')->directory('covers')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120),
                Ringgit::input('price_west_sen')->label('Harga Semenanjung')->required($published),
                Ringgit::input('price_east_sen')->label('Harga Sabah/Sarawak')->required($published),
                TextInput::make('weight_g')->label('Berat')->suffix('gram')->integer()->minValue(1)->maxValue(10000)->required($published)
                    ->helperText('Diperlukan untuk mengira kos pos.'),
                TextInput::make('stock')->label('Stok di tangan')->integer()->minValue(fn (?Book $record) => $record?->stock_reserved ?? 0)->default(0)->required()
                    ->helperText(fn (?Book $record) => $record?->stock_reserved ? "{$record->stock_reserved} naskhah sedang ditahan untuk pesanan." : null),
                DateTimePicker::make('published_at')->label('Diterbitkan pada')->seconds(false)->live()
                    ->helperText('Kosongkan untuk menyimpan sebagai draf.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                ImageColumn::make('cover_path')->label('')->disk('public')->imageHeight(56),
                TextColumn::make('title')->label('Judul')->searchable()->sortable()->wrap(),
                TextColumn::make('price_west_sen')->label('Semenanjung')->placeholder('Belum ada')->formatStateUsing(fn (int $state) => Ringgit::format($state)),
                TextColumn::make('price_east_sen')->label('Sabah/Sarawak')->placeholder('Belum ada')->formatStateUsing(fn (int $state) => Ringgit::format($state)),
                TextColumn::make('available')->label('Boleh dijual')->state(fn (Book $record) => $record->available())
                    ->badge()->color(fn (int $state) => $state === 0 ? 'danger' : ($state <= config('shop.low_stock') ? 'warning' : 'success')),
                TextColumn::make('published_at')->label('Status')->badge()->default('draf')
                    ->formatStateUsing(fn (Book $record) => $record->published_at === null ? 'Draf' : ($record->published_at->isFuture() ? 'Berjadual' : 'Terbit'))
                    ->color(fn (Book $record) => $record->published_at?->isPast() ? 'success' : 'gray'),
            ])
            ->filters([
                Filter::make('low')->label('Stok rendah')->query(fn ($query) => $query->whereRaw('stock - stock_reserved <= ?', [config('shop.low_stock')])),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBooks::route('/'),
            'create' => Pages\CreateBook::route('/create'),
            'edit' => Pages\EditBook::route('/{record}/edit'),
        ];
    }
}
