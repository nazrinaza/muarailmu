<?php

namespace App\Filament\Resources\Orders;

use App\Actions\AdvanceOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

final class OrderActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        $is = fn (OrderStatus ...$statuses) => fn (Order $record): bool => in_array($record->status, $statuses, true);

        return [
            self::make('accept', 'Terima bayaran', fn (AdvanceOrder $advance, Order $record, array $data) => $advance->accept($record, $data['staff_note']))
                ->visible($is(OrderStatus::PerluSemakan))
                ->modalDescription('Gunakan selepas anda mengesahkan jumlah yang diterima dalam SecurePay. Stok akan ditolak dan pelanggan menerima emel.')
                ->schema([Textarea::make('staff_note')->label('Sebab')->required()->maxLength(500)]),

            self::make('process', 'Mula sediakan', fn (AdvanceOrder $advance, Order $record) => $advance->process($record))
                ->visible($is(OrderStatus::Dibayar)),

            self::make('ship', 'Tandakan dihantar', fn (AdvanceOrder $advance, Order $record, array $data) => $advance->ship($record, $data['courier'], $data['tracking_number']))
                ->visible($is(OrderStatus::Dibayar, OrderStatus::Diproses))
                ->modalDescription('Pelanggan akan menerima emel.')
                ->schema([
                    TextInput::make('courier')->label('Kurier')->maxLength(100)->requiredWith('tracking_number'),
                    TextInput::make('tracking_number')->label('Nombor penjejakan')->maxLength(100),
                ]),

            self::make('complete', 'Selesai', fn (AdvanceOrder $advance, Order $record) => $advance->complete($record))
                ->visible($is(OrderStatus::Dihantar)),

            self::make('refund', 'Rekod pemulangan', fn (AdvanceOrder $advance, Order $record, array $data) => $advance->refund($record, $data['staff_note'], $data['restock'] ?? false))
                ->color('danger')
                ->visible($is(OrderStatus::PerluSemakan, ...OrderStatus::paid()))
                ->modalDescription('Tindakan ini merekod sahaja. Pulangkan wang melalui SecurePay atau bank secara berasingan.')
                ->schema([
                    Textarea::make('staff_note')->label('Sebab dan rujukan pemulangan')->required()->maxLength(500),
                    Toggle::make('restock')->label('Kitab kembali ke stok')
                        ->visible(fn (Order $record) => $record->stock_state === 'ditolak'),
                ]),
        ];
    }

    private static function make(string $name, string $label, callable $run): Action
    {
        return Action::make($name)
            ->label($label)
            ->authorize('update')
            ->requiresConfirmation()
            ->action(function (Order $record, array $data) use ($run): void {
                try {
                    $run(app(AdvanceOrder::class), $record, $data);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                $record->refresh();
                Notification::make()->success()->title("Pesanan {$record->number}: {$record->status->getLabel()}")->send();
            });
    }
}
