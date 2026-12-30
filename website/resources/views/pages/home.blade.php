<x-layout>
    <section class="on-brand overflow-hidden bg-brand text-white">
        <div class="wrap grid items-end gap-10 pt-12 lg:grid-cols-[3fr_2fr] lg:pt-16">
            <div class="self-center pb-4 lg:pb-16">
                <h1 class="text-heading-on-brand" style="font-size: var(--t-display); line-height: 1.12">Menyuburkan Ilmu, Menjernihkan Hati</h1>
                <p class="mt-6 max-w-xl text-lg">Kitab tasawuf dan akhlak karya Ustaz Johari Mohd Som al-Muari, berlandaskan al-Quran, al-Sunnah dan khazanah ulama muktabar.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button :href="route('books.index')">Terokai kitab</x-button>
                    <x-button :href="route($events->isNotEmpty() ? 'events.index' : 'about')" variant="on-brand">{{ $events->isNotEmpty() ? 'Lihat aktiviti' : 'Kenali Ustaz Johari' }}</x-button>
                </div>
            </div>
            <img src="{{ asset('images/ustaz-johari.webp') }}" width="720" height="900" alt="Ustaz Johari Mohd Som al-Muari" fetchpriority="high" class="mx-auto block aspect-[4/5] w-64 rounded-t-full object-cover sm:w-80 lg:w-full lg:max-w-sm">
        </div>
    </section>

    @if ($books->isNotEmpty())
        <section class="wrap py-16 lg:py-24">
            <div class="mb-8 flex flex-wrap items-baseline justify-between gap-4">
                <h2 style="font-size: var(--t-h2)">Kitab pilihan</h2>
                <a href="{{ route('books.index') }}" class="link">Lihat semua kitab</a>
            </div>
            <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                @foreach ($books as $book) <x-book-card :book="$book" /> @endforeach
            </div>
        </section>
    @endif

    @if ($events->isNotEmpty())
        <section class="border-t border-divider">
            <div class="wrap py-16 lg:py-24">
                <div class="mb-8 flex flex-wrap items-baseline justify-between gap-4">
                    <h2 style="font-size: var(--t-h2)">Program akan datang</h2>
                    <a href="{{ route('events.index') }}" class="link">Lihat semua program</a>
                </div>
                <div class="grid gap-6 lg:grid-cols-3">@foreach ($events as $event) <x-event-card :event="$event" /> @endforeach</div>
            </div>
        </section>
    @endif

    @if ($articles->isNotEmpty())
        <section class="border-t border-divider">
            <div class="wrap py-16 lg:py-24">
                <div class="mb-8 flex flex-wrap items-baseline justify-between gap-4">
                    <h2 style="font-size: var(--t-h2)">Artikel terkini</h2>
                    <a href="{{ route('articles.index') }}" class="link">Lihat semua artikel</a>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($articles as $article) <x-article-card :article="$article" /> @endforeach</div>
            </div>
        </section>
    @endif

    <section class="border-t border-divider">
        <div class="wrap grid gap-8 py-16 lg:grid-cols-2 lg:py-24">
            <h2 style="font-size: var(--t-h2)">Ilmu yang mengalir daripada guru kepada pembaca</h2>
            <div>
                <p>Muara ialah tempat sungai bertemu laut. Di sinilah pengajian Ustaz Johari di pondok, madrasah dan majlis ilmu dibukukan, supaya manfaatnya sampai lebih jauh.</p>
                <a href="{{ route('about') }}" class="link mt-4 inline-block">Baca latar belakang Ustaz Johari</a>
            </div>
        </div>
    </section>
</x-layout>
