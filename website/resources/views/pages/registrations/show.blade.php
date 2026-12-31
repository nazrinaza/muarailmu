@php
    use App\Enums\RegistrationStatus as S;
    $event = $registration->event;
    $confirmed = $registration->status === S::Disahkan;
    [$heading, $message] = match ($registration->status) {
        S::Disahkan => $event->ends_at->isPast()
            ? ['Program sudah tamat', 'Terima kasih kerana mendaftar.']
            : ['Pendaftaran anda disahkan', "Butiran ini juga dihantar ke {$registration->email}."],
        S::MenungguBayaran => ['Bayaran belum diterima', 'Tempat anda ditahan sehingga '.$registration->expires_at->translatedFormat('l, j F, g.i A').'. Tekan butang bayar di bawah untuk menyelesaikan pendaftaran. Jika anda baru sahaja membayar, tunggu sebentar kerana halaman ini menyemak sendiri. Jangan bayar sekali lagi jika wang sudah ditolak daripada akaun bank anda.'],
        S::SenaraiMenunggu => ['Anda dalam senarai menunggu', 'Kami akan menghantar emel jika ada tempat kosong.'],
        S::PerluSemakan => $event->cancelled_at
            ? ['Program dibatalkan', 'Yuran anda akan dipulangkan. Kami akan menghubungi anda.']
            : ['Bayaran diterima dan sedang disemak', 'Pasukan kami akan menyemak pendaftaran ini dan menghubungi anda.'],
        S::Dibatalkan => $event->cancelled_at ? ['Program dibatalkan', 'Program ini tidak akan diadakan.'] : ['Pendaftaran dibatalkan', 'Tempat anda sudah dilepaskan.'],
        S::Luput => ['Tempoh bayaran sudah tamat', 'Tempat anda sudah dilepaskan. Anda boleh mendaftar semula jika masih ada tempat.'],
        S::Dipulangkan => ['Yuran dipulangkan', 'Hubungi kami jika ada pertanyaan tentang pemulangan wang.'],
    };
@endphp
<x-layout title="Pendaftaran {{ $registration->number }}" noindex>
    <div class="wrap max-w-3xl! py-12" @if ($registration->canBePaid()) data-pending="{{ $registration->number }}" @endif>
        <x-notice />
        <p class="text-muted">Pendaftaran {{ $registration->number }}</p>
        <h1 class="mt-1" style="font-size: var(--t-h2)">{{ $heading }}</h1>
        <p class="mt-3" role="status">{{ $message }}</p>
        @if ($registration->canBePaid())<div class="mt-6 flex flex-wrap gap-3"><x-button :href="URL::signedRoute('registrations.pay', $registration)">Bayar <x-rm :sen="$registration->total_sen" /></x-button><x-button :href="request()->fullUrl()" variant="outline">Semak lagi</x-button></div>@endif

        <section class="mt-10 rounded-card border border-divider bg-surface p-6">
            <h2 class="mb-4 text-xl"><a href="{{ route('events.show', $event->slug) }}" class="hover:underline">{{ $event->title }}</a></h2>
            <dl class="grid gap-x-8 gap-y-0.5 sm:grid-cols-[auto_1fr] sm:gap-y-3 max-sm:[&_dt:not(:first-child)]:mt-3">
                <dt class="text-muted">Peserta</dt><dd>{{ $registration->name }}</dd>
                <dt class="text-muted">Masa</dt><dd>{{ $event->when() }}</dd>
                <dt class="text-muted">Tempat</dt><dd>{{ $event->place() }}</dd>
                @if ($confirmed && $event->is_online && ! $event->ends_at->isPast())
                    <dt class="text-muted">Pautan</dt><dd class="min-w-0 break-words">@if ($event->online_url)<a href="{{ $event->online_url }}" class="link" rel="noreferrer">{{ $event->online_url }}</a>@else Akan dihantar melalui emel sebelum program.@endif</dd>
                @endif
                @if ($registration->total_sen)<dt class="text-muted">Yuran</dt><dd><x-rm :sen="$registration->total_sen" />{{ $registration->paid_at ? ', dibayar pada '.$registration->paid_at->translatedFormat('j F Y, g.i A') : '' }}</dd>@endif
            </dl>
            <p class="mt-6 text-sm text-muted">{{ config('shop.legal_name') }}, No. SSM {{ config('shop.registration') }}</p>
        </section>

        <div class="no-print mt-8 flex flex-wrap items-center gap-3">
            @if ($registration->hasReceipt())<x-button :href="$registration->receiptUrl()">Muat turun resit (PDF)</x-button>@endif
            @if ($registration->canCancel())
                <form method="POST" action="{{ URL::signedRoute('registrations.cancel', $registration) }}" data-confirm="Batalkan pendaftaran ini? Tempat anda akan diberi kepada orang lain.">@csrf<x-button type="submit" variant="outline">Batalkan pendaftaran</x-button></form>
                <p class="text-sm text-muted">Boleh dibatalkan sehingga {{ $registration->cancelDeadline()->translatedFormat('l, j F, g.i A') }}.</p>
            @elseif ($confirmed && ! $event->ends_at->isPast())
                <p>Tidak dapat hadir? <a href="{{ route('contact') }}" class="link">Hubungi kami</a> dengan nombor pendaftaran anda.</p>
            @endif
        </div>
    </div>
</x-layout>
