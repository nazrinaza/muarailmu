{{-- Bar mendatar: judul penuh di atas, nilai di kanan. Teks membawa semua maklumat, bar hanya hiasan. --}}
<x-filament-widgets::widget class="mi-kad">
    <x-filament::section :heading="$heading" :description="$description">
        @if ($legend && $rows)
            <p class="mi-petunjuk" aria-hidden="true"><i class="mi-bar-1"></i>{{ $legend[0] }}<i class="mi-bar-2"></i>{{ $legend[1] }}</p>
        @endif
        @if ($rows)
            <ul class="mi-bar">
                @foreach ($rows as $row)
                    <li>
                        <a href="{{ $row['url'] }}">{{ $row['title'] }}</a><b>{{ $row['value'] }}</b>
                        @if ($row['parts'])
                            <span class="mi-bar-trek" aria-hidden="true">@foreach ($row['parts'] as $i => $percent)@if ($percent > 0)<i class="mi-bar-{{ $i + 1 }}" style="width: {{ $percent }}%"></i>@endif @endforeach</span>
                        @endif
                        @if ($row['note'])<small>{{ $row['note'] }}</small>@endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mi-kosong">{{ $empty }}</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
