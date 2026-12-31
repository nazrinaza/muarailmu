<x-layout>
    <section class="pelita on-brand relative -mt-px overflow-hidden bg-brand text-white">
        <img src="{{ asset('images/pelita.webp') }}" width="1199" height="1312" alt="Ilustrasi seorang penulis bertengkolok menulis dengan pena bulu di bawah cahaya pelita" fetchpriority="high" class="hero-pelita block aspect-[1199/1312] w-full object-cover sm:ml-auto sm:h-[32rem] sm:w-auto lg:absolute lg:inset-y-0 lg:right-0 lg:h-full lg:max-w-[56%] min-[1520px]:right-[calc(50%-760px)]">
        <div class="wrap relative -mt-8 pb-14 lg:mt-0 lg:flex lg:min-h-[38rem] lg:items-center lg:py-16">
            <div class="lg:max-w-[36rem]">
                <h1 class="text-heading-on-brand" style="font-size: clamp(2.125rem, 1.5rem + 2.2vw, 3.25rem); line-height: 1.12">Menyuburkan Ilmu, <br>Menjernihkan Hati</h1>
                <p class="mt-6 max-w-xl text-lg">Kitab tasawuf dan akhlak karya Ustaz Johari Mohd Som al-Muari, berlandaskan al-Quran, al-Sunnah dan khazanah ulama muktabar.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button :href="route('books.index')">Terokai kitab</x-button>
                    <x-button :href="route($events->isNotEmpty() ? 'events.index' : 'about')" variant="on-brand">{{ $events->isNotEmpty() ? 'Lihat aktiviti' : 'Kenali Ustaz Johari' }}</x-button>
                </div>
            </div>
        </div>
    </section>
    <div class="garis-pelita"></div>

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
    <x-newsletter />
</x-layout>
