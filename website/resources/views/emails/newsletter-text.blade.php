{!! $subjectLine !!}

{!! $plain !!}

----
{!! config('shop.legal_name') !!}
No. SSM {!! config('shop.registration') !!}
{!! config('app.url') !!}

@if ($stopUrl)
Berhenti melanggan: {!! $stopUrl !!}
@else
Ini emel ujian.
@endif
