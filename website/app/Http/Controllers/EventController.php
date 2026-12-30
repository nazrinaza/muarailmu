<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class EventController extends Controller
{
    public function index(Request $request): View
    {
        $month = $this->month($request->string('bulan')->toString());

        return view('pages.events.index', [
            'events' => Event::published()->upcoming()->withSeats()->paginate(12)->withQueryString(),
            'month' => $month,
            'weeks' => $this->weeks($month),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $event = Event::withSeats()->where('slug', $slug)->firstOrFail();
        $live = $event->published_at?->isPast() ?? false;

        abort_unless($live || $request->user()?->can('view', $event), 404); // staf boleh pratonton draf

        return view('pages.events.show', ['event' => $event, 'preview' => ! $live, 'state' => $event->registrationState()]);
    }

    private function month(string $input): CarbonImmutable
    {
        return preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $input)
            ? CarbonImmutable::createFromFormat('!Y-m', $input)
            : CarbonImmutable::parse(Event::published()->upcoming()->value('starts_at') ?? now())->startOfMonth(); // bulan program terdekat
    }

    /** Minggu Isnin hingga Ahad. Setiap hari membawa program pada tarikh itu. */
    private function weeks(CarbonImmutable $month): Collection
    {
        $from = $month->startOfWeek(CarbonImmutable::MONDAY);
        $to = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $events = Event::published()->whereBetween('starts_at', [$from, $to])->orderBy('starts_at')->get()->groupBy(fn (Event $event) => $event->starts_at->toDateString());

        return collect($from->toPeriod($to, '1 day'))
            ->map(fn ($day) => (object) ['date' => $day, 'events' => $events->get($day->toDateString(), collect())])
            ->chunk(7);
    }
}
