<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus as S;
use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

class EventSeats extends Widget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;

    protected string $view = 'filament.bars';

    public static function canView(): bool
    {
        return auth()->user()->managesEvents();
    }

    /** Pemilik berkongsi baris ini dengan pesanan terkini. */
    public function getColumnSpan(): int|string|array
    {
        return auth()->user()->managesShop() ? 1 : 'full';
    }

    protected function getViewData(): array
    {
        $events = Event::published()->upcoming()->whereNull('cancelled_at')->where('takes_registration', true)
            ->withCount([
                'registrations as confirmed' => fn (Builder $query) => $query->where('status', S::Disahkan),
                'registrations as pending' => fn (Builder $query) => $query->whereIn('status', [S::MenungguBayaran, S::PerluSemakan]),
                'registrations as waiting' => fn (Builder $query) => $query->where('status', S::SenaraiMenunggu),
            ])->limit(5)->get();

        return [
            'heading' => 'Tempat program akan datang',
            'description' => null,
            'legend' => ['Disahkan', 'Belum selesai bayar'],
            'empty' => 'Tiada program akan datang.',
            'rows' => $events->map(function (Event $event) {
                $taken = $event->confirmed + $event->pending;
                // Tempat boleh melebihi had jika staf mengurangkan kapasiti kemudian, jadi bar dikira daripada yang lebih besar.
                $whole = max($event->capacity, $taken, 1);

                return [
                    'title' => $event->title, 'url' => EventResource::getUrl('edit', ['record' => $event]),
                    'value' => $event->capacity ? "{$taken} / {$event->capacity}" : "{$taken} orang",
                    'parts' => $event->capacity ? [round($event->confirmed / $whole * 100, 1), round($event->pending / $whole * 100, 1)] : null,
                    'note' => implode(', ', array_filter([
                        $event->starts_at->translatedFormat('j M'),
                        $event->capacity ? null : 'tiada had tempat',
                        $event->pending ? "{$event->pending} belum selesai bayar" : null,
                        $event->waiting ? "{$event->waiting} dalam senarai menunggu" : null,
                    ])),
                ];
            })->all(),
        ];
    }
}
