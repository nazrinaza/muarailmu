<x-mail::message :preheader="$preheader">
# {{ $subjectLine }}

<div>{!! $body !!}</div>

<x-slot:subcopy>
@if ($stopUrl)
Anda menerima emel ini kerana anda bersetuju menerima makluman Muara Ilmu. [Berhenti melanggan]({{ $stopUrl }})
@else
Ini emel ujian. Pautan berhenti melanggan akan keluar di sini untuk setiap pelanggan.
@endif
</x-slot:subcopy>
</x-mail::message>
