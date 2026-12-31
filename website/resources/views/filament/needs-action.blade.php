<x-filament-widgets::widget>
    <section class="mi-tindakan">
        <h2>Perlu tindakan</h2>
        @if ($items)
            <ul>
                @foreach ($items as $item)
                    <li><a href="{{ $item['url'] }}"><b>{{ $item['count'] }}</b><span>{{ $item['label'] }}</span></a></li>
                @endforeach
            </ul>
        @else
            <p>Tiada apa yang tertangguh sekarang.</p>
        @endif
    </section>
</x-filament-widgets::widget>
