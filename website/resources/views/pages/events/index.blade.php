<x-layout title="Aktiviti Dakwah" description="Kuliah, kelas pengajian dan program komuniti Muara Ilmu.">
    <div class="wrap py-12">
        <h1 style="font-size: var(--t-h2)">Aktiviti Dakwah</h1>
        <div class="mt-8 grid items-start gap-12 lg:grid-cols-[1fr_1fr]">
            <div>
                @forelse ($events as $event)
                    <div class="mb-4"><x-event-card :event="$event" level="h2" /></div>
                @empty
                    <p>Belum ada program baharu. @if (config('shop.whatsapp'))<a href="https://wa.me/{{ config('shop.whatsapp') }}" class="link">Hubungi kami melalui WhatsApp</a> untuk bertanya.@else Sila semak semula nanti.@endif</p>
                @endforelse
                <div class="mt-8">{{ $events->links() }}</div>
            </div>
            <x-calendar :month="$month" :weeks="$weeks" />
        </div>
    </div>
</x-layout>
