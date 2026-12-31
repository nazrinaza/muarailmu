@props(['preheader' => null])
<x-mail::layout>
<x-slot:head>
<style>
@media only screen and (max-width: 600px) {
.band { width: 100% !important; border-radius: 0 !important; }
.inner-body { border-radius: 0 !important; }
.header { padding-top: 0 !important; }
.content-cell { padding: 28px 20px !important; }
}
</style>
</x-slot:head>

<x-slot:header>
<x-mail::header :url="config('app.url')" :preheader="$preheader" />
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
**{{ config('shop.legal_name') }}**<br>No. SSM {{ config('shop.registration') }}

[{{ parse_url(config('app.url'), PHP_URL_HOST) }}]({{ config('app.url') }}){{ config('shop.email') ? ' | '.config('shop.email') : '' }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
