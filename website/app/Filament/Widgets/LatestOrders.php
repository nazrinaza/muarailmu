<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\Ringgit;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 7;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()->managesShop();
    }

    public function getColumnSpan(): int|string|array
    {
        return auth()->user()->managesEvents() ? ['default' => 1, 'lg' => 2] : 'full';
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pesanan terkini')
            ->query(Order::query()->latest('id')->limit(5))
            ->paginated(false)
            ->emptyStateHeading('Belum ada pesanan')
            ->recordUrl(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('number')->label('Nombor'),
                TextColumn::make('buyer_name')->label('Pembeli')->limit(24),
                TextColumn::make('total_sen')->label('Jumlah')->formatStateUsing(fn (int $state) => Ringgit::format($state))->alignEnd(),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Masa')->since()->visibleFrom('md'),
            ]);
    }
}
