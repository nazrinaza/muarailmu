@props(['title' => null, 'description' => 'Kitab, majlis dan tulisan ilmu bersama Ustaz Johari Mohd Som al-Muari.', 'noindex' => false, 'arabic' => false, 'image' => null])
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "$title | Muara Ilmu" : 'Muara Ilmu | Menyuburkan Ilmu, Menjernihkan Hati' }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#1F374F">
    @if ($noindex)
        <meta name="robots" content="noindex">
    @else
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:title" content="{{ $title ?? 'Muara Ilmu' }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:image" content="{{ $image ?? asset('images/kongsi.jpg') }}">
    @endif
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @if ($arabic)
        @fonts(['literata', 'hanken-grotesk', 'amiri'])
    @else
        @fonts(['literata', 'hanken-grotesk'])
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="flex min-h-screen flex-col">
<a href="#kandungan" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-action focus:p-3 focus:text-on-action">Langkau ke kandungan</a>

@php
    $links = ['home' => 'Utama', 'books.index' => 'Kedai Kitab', 'articles.index' => 'Ilmu & Artikel', 'events.index' => 'Aktiviti', 'about' => 'Tentang Kami', 'contact' => 'Hubungi'];
    $count = app(\App\Services\Cart::class)->count();
@endphp
@if (app()->environment('staging'))<p class="no-print bg-action p-2 text-center text-sm font-semibold text-on-action">Laman ujian. Pesanan dan bayaran di sini tidak benar.</p>@endif
<header class="on-brand no-print bg-brand text-white">
    <div class="wrap flex min-h-20 items-center gap-6">
        <button type="button" data-menu-toggle aria-expanded="false" aria-controls="menu" class="min-h-11 min-w-11 font-semibold lg:hidden">Menu</button>
        <a href="{{ route('home') }}" class="mx-auto lg:mx-0">
            <img src="{{ asset('images/logo.webp') }}" srcset="{{ asset('images/logo-2x.webp') }} 2x" width="100" height="68" alt="Muara Ilmu, laman utama">
        </a>
        <nav aria-label="Utama" class="hidden flex-1 gap-6 lg:flex xl:gap-8">
            @foreach ($links as $route => $label)
                <a href="{{ route($route) }}" @if (request()->routeIs($route, str_replace('.index', '.*', $route))) aria-current="page" @endif class="py-3 decoration-action decoration-2 underline-offset-8 hover:underline aria-[current]:underline">{{ $label }}</a>
            @endforeach
        </nav>
        <a href="{{ route('cart.show') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold">
            Troli <span class="grid min-w-6 place-items-center rounded-full bg-action px-1.5 text-sm text-on-action">{{ $count }}<span class="sr-only"> kitab</span></span>
        </a>
    </div>
    <nav id="menu" aria-label="Telefon" class="hidden bg-deep lg:hidden">
        <div class="wrap grid py-3">
            @foreach ($links as $route => $label)
                <a href="{{ route($route) }}" class="py-3">{{ $label }}</a>
            @endforeach
        </div>
    </nav>
</header>

<main id="kandungan" class="flex-1">{{ $slot }}</main>

<footer class="on-brand no-print bg-deep text-white">
    <div class="wrap flex flex-wrap justify-between gap-8 py-12">
        <div class="max-w-sm">
            <p class="font-heading text-xl text-heading-on-brand">Muara Ilmu</p>
            <p class="mt-2">Menyuburkan Ilmu, Menjernihkan Hati</p>
            <p class="mt-6 text-sm">{{ config('shop.legal_name') }}<br>No. SSM {{ config('shop.registration') }}</p>
        </div>
        <nav aria-label="Dasar" class="grid content-start gap-1">
            @foreach (['policies.shipping' => 'Penghantaran', 'policies.returns' => 'Pemulangan', 'policies.terms' => 'Terma jualan', 'policies.privacy' => 'Privasi', 'contact' => 'Hubungi kami'] as $route => $label)
                <a href="{{ route($route) }}" class="py-1.5 underline-offset-4 hover:underline">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</footer>
</body>
</html>
