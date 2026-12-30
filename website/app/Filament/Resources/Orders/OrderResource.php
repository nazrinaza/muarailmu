<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Support\Ringgit;
use App\Models\Order;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationBadge(): ?string
    {
        return (string) Order::whereIn('status', [OrderStatus::Dibayar, OrderStatus::Diproses, OrderStatus::PerluSemakan])->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pesanan perlu tindakan';
    }

    public static function infolist(Schema $schema): Schema
    {
        $money = fn (?int $state) => Ringgit::format($state);

        return $schema->columns(3)->components([
            Section::make('Kitab')->columnSpan(2)->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(3)->schema([
                    TextEntry::make('title')->label('Judul'),
                    TextEntry::make('quantity')->label('Kuantiti'),
                    TextEntry::make('unit_price_sen')->label('Harga seunit')->formatStateUsing($money),
                ]),
                TextEntry::make('subtotal_sen')->label('Jumlah kitab')->formatStateUsing($money)->inlineLabel(),
                TextEntry::make('shipping_sen')->label('Pos')->formatStateUsing($money)->inlineLabel(),
                TextEntry::make('total_sen')->label('Jumlah')->formatStateUsing($money)->weight('bold')->inlineLabel(),
            ]),
            Section::make('Pesanan')->columnSpan(1)->schema([
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')->label('Dibuat')->dateTime('j M Y, g:i A'),
                TextEntry::make('paid_at')->label('Dibayar')->dateTime('j M Y, g:i A')->placeholder('Belum'),
                TextEntry::make('courier')->label('Kurier')->placeholder('Belum ada'),
                TextEntry::make('tracking_number')->label('Penjejakan')->placeholder('Belum ada')->copyable(),
                TextEntry::make('staff_note')->label('Nota staf')->placeholder('Tiada'),
            ]),
            Section::make('Penerima')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('buyer_name')->label('Nama'),
                TextEntry::make('buyer_phone')->label('Telefon')->copyable(),
                TextEntry::make('buyer_email')->label('Emel')->copyable(),
                TextEntry::make('alamat')->label('Alamat')->state(fn (Order $record) => $record->delivery_method === 'ambil'
                    ? 'Ambil sendiri'
                    : collect([$record->address_line1, $record->address_line2, "{$record->postcode} {$record->city}", $record->state])->filter()->implode(', '))->copyable(),
            ]),
            Section::make('Cubaan bayaran')->columnSpan(1)->schema([
                RepeatableEntry::make('payments')->hiddenLabel()->placeholder('Tiada')->schema([
                    TextEntry::make('successful')->label('Keputusan')->badge()
                        ->formatStateUsing(fn (bool $state) => $state ? 'Berjaya' : 'Gagal')->color(fn (bool $state) => $state ? 'success' : 'danger'),
                    TextEntry::make('amount_sen')->label('Jumlah diterima')->formatStateUsing($money)->placeholder('Tidak diketahui'),
                    TextEntry::make('reference')->label('Rujukan')->placeholder('Tiada')->copyable(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nombor')->searchable()->copyable(),
                TextColumn::make('buyer_name')->label('Pembeli')->searchable(['buyer_name', 'buyer_email', 'buyer_phone']),
                TextColumn::make('total_sen')->label('Jumlah')->sortable()->formatStateUsing(fn (int $state) => Ringgit::format($state)),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Dibuat')->since()->dateTimeTooltip()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->multiple()->options(OrderStatus::class)])
            ->recordActions([ViewAction::make(), ActionGroup::make(OrderActions::all())]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
