@props(['event', 'level' => 'h3'])
@php
    $left = $event->seatsLeft();
    [$note, $tone] = match ($event->registrationState()) {
        'dibatalkan' => ['Program dibatalkan', 'text-danger'],
        'penuh' => ['Penuh. Senarai menunggu dibuka', 'text-warning'],
        'tutup' => ['Pendaftaran ditutup', 'text-muted'],
        'tamat' => ['Sudah tamat', 'text-muted'],
        'tiada' => ['Terbuka, tanpa pendaftaran', 'text-success'],
        default => $left !== null && $left <= 10 ? ["Tinggal {$left} tempat", 'text-warning'] : ['Pendaftaran dibuka', 'text-success'],
    };
@endphp
<article class="relative flex gap-5 rounded-card border border-divider bg-surface p-5">
    <p aria-hidden="true" class="on-brand flex h-20 w-16 shrink-0 flex-col items-center justify-center rounded-control bg-brand leading-none text-white">
        <span class="font-heading text-3xl text-heading-on-brand">{{ $event->starts_at->format('j') }}</span>
        <span class="mt-1 text-sm">{{ $event->starts_at->translatedFormat('M') }}</span>
    </p>
    <div class="min-w-0">
        <p class="text-sm text-muted">{{ $event->type->getLabel() }}</p>
        <{{ $level }} class="mt-0.5 text-lg leading-snug"><a href="{{ route('events.show', $event->slug) }}" class="after:absolute after:inset-0 hover:underline">{{ $event->title }}</a></{{ $level }}>
        <p class="mt-2 text-sm">{{ $event->when() }}</p>
        <p class="text-sm text-muted">{{ $event->is_online ? 'Dalam talian' : ($event->venue ?: 'Tempat akan dimaklumkan') }}</p>
        <p class="mt-2 text-sm"><span class="font-semibold"><x-fee :event="$event" /></span> <span class="ml-2 font-semibold {{ $tone }}">{{ $note }}</span></p>
    </div>
</article>
