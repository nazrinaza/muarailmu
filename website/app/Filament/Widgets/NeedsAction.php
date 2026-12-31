<?php

namespace App\Filament\Widgets;

use App\Enums\ArticleStatus;
use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Article;
use App\Models\Book;
use App\Models\Order;
use App\Models\Registration;
use Filament\Widgets\Widget;

/** Kerja yang menunggu staf ini, setiap satu dengan pautan ke senarai yang sudah ditapis. */
class NeedsAction extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.needs-action';

    protected function getViewData(): array
    {
        $user = auth()->user();
        $status = fn (string $resource, array $values) => $resource::getUrl('index', ['filters' => ['status' => ['values' => array_column($values, 'value')]]]);
        $ship = [OrderStatus::Dibayar, OrderStatus::Diproses];
        $items = [];

        if ($user->managesShop()) {
            $items[] = ['count' => Order::whereIn('status', $ship)->count(), 'label' => 'pesanan perlu dihantar', 'url' => $status(OrderResource::class, $ship)];
            $items[] = ['count' => Order::where('status', OrderStatus::PerluSemakan)->count(), 'label' => 'bayaran pesanan perlu disemak', 'url' => $status(OrderResource::class, [OrderStatus::PerluSemakan])];
            $items[] = ['count' => Book::published()->whereRaw('stock - stock_reserved <= ?', [config('shop.low_stock')])->count(), 'label' => 'kitab hampir habis stok', 'url' => BookResource::getUrl('index', ['filters' => ['low' => ['isActive' => 'true']]])];
        }

        if ($user->managesEvents()) {
            $events = Registration::where('status', RegistrationStatus::PerluSemakan)->pluck('event_id');
            // Satu program: terus ke pesertanya. Beberapa program: senarai penuh, termasuk yang sudah tamat.
            $url = $events->unique()->count() === 1
                ? EventResource::getUrl('edit', ['record' => $events->first()])
                : EventResource::getUrl('index', ['filters' => ['upcoming' => ['isActive' => '0']]]);
            $items[] = ['count' => $events->count(), 'label' => 'bayaran program perlu disemak', 'url' => $url];
        }

        if ($user->writesArticles()) {
            $items[] = ['count' => Article::where('status', ArticleStatus::Semakan)->count(), 'label' => 'artikel menunggu semakan', 'url' => $status(ArticleResource::class, [ArticleStatus::Semakan])];
        }

        return ['items' => array_values(array_filter($items, fn (array $item) => $item['count'] > 0))];
    }
}
