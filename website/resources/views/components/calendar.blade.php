@props(['month', 'weeks'])
<section aria-labelledby="kalendar" class="hidden lg:block">
    <div class="mb-4 flex items-center justify-between">
        <h2 id="kalendar" class="text-xl">{{ $month->translatedFormat('F Y') }}</h2>
        <div class="flex gap-2">
            <a href="{{ route('events.index', ['bulan' => $month->subMonth()->format('Y-m')]) }}" class="link py-2">Bulan lepas</a>
            <a href="{{ route('events.index', ['bulan' => $month->addMonth()->format('Y-m')]) }}" class="link ml-3 py-2">Bulan depan</a>
        </div>
    </div>
    <table class="w-full table-fixed border-collapse bg-surface">
        <thead><tr>@foreach (['Isn' => 'Isnin', 'Sel' => 'Selasa', 'Rab' => 'Rabu', 'Kha' => 'Khamis', 'Jum' => 'Jumaat', 'Sab' => 'Sabtu', 'Ahd' => 'Ahad'] as $short => $name)<th scope="col" class="border border-divider p-2 text-left text-sm font-semibold"><abbr title="{{ $name }}" class="no-underline">{{ $short }}</abbr></th>@endforeach</tr></thead>
        <tbody>
            @foreach ($weeks as $week)
                <tr>
                    @foreach ($week as $day)
                        <td @if ($day->date->isToday()) aria-current="date" @endif class="h-20 border border-divider p-1.5 align-top text-sm aria-[current]:outline-2 aria-[current]:-outline-offset-2 aria-[current]:outline-action {{ $day->date->isSameMonth($month) ? '' : 'bg-bg text-muted' }}">
                            <span class="block">{{ $day->date->day }}</span>
                            @foreach ($day->events as $event)
                                <a href="{{ route('events.show', $event->slug) }}" class="mt-1 line-clamp-2 rounded-sm bg-brand px-1.5 py-0.5 text-xs text-white hover:underline {{ $event->cancelled_at ? 'line-through' : '' }}">{{ $event->title }}</a>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
