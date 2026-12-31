@php
    use App\Enums\RegistrationStatus as S;
    $event = $registration->event;
    $status = $registration->status;
@endphp
<x-mail::message :preheader="$event->cancelled_at ? 'Program ini dibatalkan.' : $event->when()">
<span class="status status-{{ $event->cancelled_at ? 'danger' : $status->getColor() }}">{{ $event->cancelled_at ? 'Program dibatalkan' : $status->getLabel() }}</span>

# {{ $event->title }}

Assalamualaikum {{ $registration->name }},

@if ($event->cancelled_at)
Program ini dibatalkan. {{ $registration->paid_at ? 'Yuran anda akan dipulangkan dan kami akan menghubungi anda.' : 'Maaf atas kesulitan ini.' }}
@elseif ($reminder)
Ini peringatan untuk program yang anda daftar.
@elseif ($status === S::Disahkan)
Pendaftaran anda **disahkan**.
@elseif ($status === S::MenungguBayaran)
Ada tempat untuk anda. Selesaikan bayaran RM{{ \App\Services\SecurePay::toRinggit($registration->total_sen) }} sebelum **{{ $registration->expires_at->translatedFormat('l, j F Y, g.i A') }}**. Selepas itu tempat diberi kepada orang lain.
@elseif ($status === S::SenaraiMenunggu)
Program ini sudah penuh, jadi anda berada dalam **senarai menunggu**. Kami akan menghantar emel jika ada tempat kosong. Jangan hadir sebelum menerima pengesahan.
@elseif ($status === S::PerluSemakan)
Bayaran anda diterima dan sedang disemak oleh pasukan kami.
@elseif ($status === S::Dipulangkan)
Yuran anda direkodkan sebagai dipulangkan.
@else
Pendaftaran anda sudah dibatalkan. Tempat anda dilepaskan.
@endif

@unless ($event->cancelled_at)
<x-mail::panel>
**Masa:** {{ $event->when() }}<br>
**Tempat:** {{ $event->place() }}
@if ($status === S::Disahkan && $event->is_online)
<br>**Pautan:** {{ $event->online_url ?: 'akan dihantar sebelum program' }}
@endif

</x-mail::panel>
@endunless

<x-mail::button :url="$registration->publicUrl()">
{{ $status === S::MenungguBayaran && ! $event->cancelled_at ? 'Bayar sekarang' : 'Lihat pendaftaran' }}
</x-mail::button>

@if (! $event->cancelled_at && $registration->hasReceipt())
[Muat turun resit (PDF)]({{ $registration->receiptUrl() }})

@endif
@if (! $event->cancelled_at && $registration->canCancel())
Jika anda tidak dapat hadir, sila batalkan melalui butang di atas sebelum {{ $registration->cancelDeadline()->translatedFormat('l, j F, g.i A') }}, supaya orang lain boleh mengambil tempat anda.
@endif

Nombor pendaftaran: {{ $registration->number }}
</x-mail::message>
