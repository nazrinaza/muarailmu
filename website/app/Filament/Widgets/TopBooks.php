<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Books\BookResource;
use App\Models\OrderItem;
use Filament\Widgets\Widget;

class TopBooks extends Widget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected string $view = 'filament.bars';

    public static function canView(): bool
    {
        return auth()->user()->managesShop();
    }

    protected function getViewData(): array
    {
        $top = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('books', 'books.id', '=', 'order_items.book_id')
            ->whereIn('orders.status', OrderStatus::paid())->where('orders.paid_at', '>=', today()->subDays(89))
            ->groupBy('books.id', 'books.title')->selectRaw('books.id, books.title, SUM(order_items.quantity) as sold')
            ->orderByDesc('sold')->orderBy('books.title')->limit(5)->toBase()->get();

        return [
            'heading' => 'Kitab paling laris',
            'description' => 'Naskhah terjual, 90 hari lepas',
            'legend' => null,
            'empty' => 'Belum ada kitab terjual dalam tempoh ini.',
            'rows' => $top->map(fn ($book) => [
                'title' => $book->title, 'url' => BookResource::getUrl('edit', ['record' => $book->id]),
                'value' => (int) $book->sold, 'parts' => [round($book->sold / $top->first()->sold * 100, 1)], 'note' => null,
            ])->all(),
        ];
    }
}
