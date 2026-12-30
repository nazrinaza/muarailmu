@php
    $left = $event->seatsLeft();
    $schema = array_filter([
        '@context' => 'https://schema.org', '@type' => 'Event', 'name' => $event->title, 'description' => $event->description,
        'startDate' => $event->starts_at->toIso8601String(), 'endDate' => $event->ends_at->toIso8601String(), 'image' => $event->posterUrl(),
        'eventStatus' => 'https://schema.org/'.($event->cancelled_at ? 'EventCancelled' : 'EventScheduled'),
        'eventAttendanceMode' => 'https://schema.org/'.($event->is_online ? 'OnlineEventAttendanceMode' : 'OfflineEventAttendanceMode'),
        'location' => $event->is_online ? ['@type' => 'VirtualLocation', 'url' => url()->current()] : ['@type' => 'Place', 'name' => $event->venue ?: 'Akan dimaklumkan', 'address' => $event->address],
        'organizer' => ['@type' => 'Organization', 'name' => 'Muara Ilmu', 'url' => url('/')],
        'offers' => $event->takes_registration ? ['@type' => 'Offer', 'price' => \App\Services\SecurePay::toRinggit($event->fee_sen), 'priceCurrency' => 'MYR', 'url' => url()->current(),
            'availability' => 'https://schema.org/'.($state === 'dibuka' ? 'InStock' : 'SoldOut')] : null,
    ]);
@endphp
<x-layout :title="$event->title" :description="str($event->description ?: $event->when().'. '.$event->place())->squish()->limit(155)" :image="$event->posterUrl()" :noindex="$preview">
    <x-slot:head><script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!}</script></x-slot:head>
    @if ($preview)<x-preview-notice />@endif
    <div class="wrap py-10 lg:py-16">
        <a href="{{ route('events.index') }}" class="link">Kembali ke Aktiviti Dakwah</a>
        <div class="mt-6 grid items-start gap-10 lg:grid-cols-[3fr_2fr] lg:gap-16">
            <div>
                <p class="text-muted">{{ $event->type->getLabel() }}</p>
                <h1 class="mt-1" style="font-size: var(--t-h2); line-height: 1.2">{{ $event->title }}</h1>
                @if ($state === 'dibatalkan')<p role="status" class="mt-6 rounded-control border border-danger bg-surface p-4 font-semibold text-danger">Program ini sudah dibatalkan. Peserta berdaftar dimaklumkan melalui emel.</p>@endif
                <dl class="mt-6 grid gap-x-8 gap-y-0.5 sm:grid-cols-[auto_1fr] sm:gap-y-3 max-sm:[&_dt:not(:first-child)]:mt-3">
                    <dt class="text-muted">Masa</dt><dd class="font-semibold">{{ $event->when() }}</dd>
                    <dt class="text-muted">Tempat</dt><dd>{{ $event->place() }}@if ($event->is_online)<br><span class="text-sm text-muted">Pautan dihantar melalui emel kepada peserta berdaftar.</span>@endif</dd>
                    @if ($event->speaker)<dt class="text-muted">Penyampai</dt><dd>{{ $event->speaker }}</dd>@endif
                    <dt class="text-muted">Yuran</dt><dd><x-fee :event="$event" /></dd>
                </dl>
                @if ($event->description)<div class="mt-8 font-heading leading-relaxed" style="max-width: var(--w-article)">{!! nl2br(e($event->description)) !!}</div>@endif
                @if ($event->posterUrl())<img src="{{ $event->posterUrl() }}" alt="Poster {{ $event->title }}" loading="lazy" class="mt-10 w-full max-w-lg rounded-card">@endif
            </div>

            <aside id="daftar" class="scroll-mt-6 rounded-card border border-divider bg-surface p-6">
                @if (in_array($state, ['dibuka', 'penuh'], true) && ! $preview)
                    <h2 class="text-xl">{{ $state === 'penuh' ? 'Sertai senarai menunggu' : 'Daftar' }}</h2>
                    <p class="mt-2 mb-6">
                        @if ($state === 'penuh') Tempat sudah penuh. Kami akan menghantar emel jika ada tempat kosong.
                        @elseif ($left !== null) {{ $left }} tempat masih ada.
                        @else Satu borang untuk seorang peserta. @endif
                    </p>
                    <x-notice />
                    <form method="POST" action="{{ route('events.register', $event->slug) }}" novalidate data-once class="grid gap-5">
                        @csrf
                        <x-field name="name" label="Nama penuh" autocomplete="name" required />
                        <x-field name="email" label="Emel" type="email" autocomplete="email" required hint="Pengesahan dihantar ke sini." />
                        <x-field name="phone" label="Telefon" type="tel" autocomplete="tel" required hint="Contoh: 012-345 6789" />
                        <label class="flex items-start gap-3"><input type="checkbox" name="marketing_consent" value="1" class="mt-1.5" @checked(old('marketing_consent'))> <span>Hantar makluman kitab dan program baharu kepada saya. Anda boleh berhenti pada bila-bila masa.</span></label>
                        <x-button type="submit" class="w-full">
                            @if ($state === 'penuh') Sertai senarai menunggu @elseif ($event->fee_sen) Daftar dan bayar <x-rm :sen="$event->fee_sen" /> @else Daftar percuma @endif
                        </x-button>
                    </form>
                    <p class="mt-4 text-sm text-muted">Maklumat ini digunakan untuk mengurus program. Lihat <a href="{{ route('policies.privacy') }}" class="link">dasar privasi</a>.</p>
                @else
                    <h2 class="text-xl">Pendaftaran</h2>
                    <p class="mt-2">{{ match ($state) {
                        'tiada' => 'Program ini terbuka. Anda tidak perlu mendaftar.',
                        'dibatalkan' => 'Program dibatalkan.',
                        'tamat' => 'Program ini sudah tamat.',
                        'tutup' => 'Pendaftaran sudah ditutup.',
                        default => 'Borang pendaftaran dipaparkan di sini selepas program diterbitkan.',
                    } }}</p>
                    <a href="{{ route('events.index') }}" class="link mt-4 inline-block">Lihat program lain</a>
                @endif
            </aside>
        </div>
    </div>
</x-layout>
