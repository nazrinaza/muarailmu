<x-layout title="Kedai Kitab" description="Senarai kitab terbitan Akademi Muara Ilmu.">
    <div class="wrap py-12">
        <h1 style="font-size: var(--t-h2)">Kedai Kitab</h1>
        <form action="{{ route('books.index') }}" class="mt-6 flex max-w-xl gap-2" role="search">
            <label for="cari" class="sr-only">Cari kitab</label>
            <input id="cari" name="cari" type="search" value="{{ $search }}" placeholder="Judul, penulis atau ISBN" class="input">
            @if ($category)<input type="hidden" name="kategori" value="{{ $category }}">@endif
            <x-button type="submit" variant="outline">Cari</x-button>
        </form>
        @if ($categories->count() > 1)
            <nav aria-label="Kategori" class="mt-6 flex flex-wrap gap-2">
                @foreach (['' => 'Semua', ...$categories->mapWithKeys(fn ($name) => [$name => $name])] as $value => $label)
                    <a href="{{ route('books.index', array_filter(['kategori' => $value, 'cari' => $search])) }}" @if ($category === $value) aria-current="true" @endif
                       class="inline-flex min-h-11 items-center rounded-full border border-input px-4 hover:border-heading aria-[current]:border-heading aria-[current]:bg-brand aria-[current]:text-white">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
        @if ($books->isEmpty())
            <p class="mt-12">{{ $search ? "Tiada kitab untuk \"{$search}\". Cuba judul atau nama lain." : 'Belum ada kitab untuk dijual di sini.' }} @if ($search || $category)<a href="{{ route('books.index') }}" class="link">Lihat semua kitab</a>@endif</p>
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                @foreach ($books as $book) <x-book-card :book="$book" /> @endforeach
            </div>
            <div class="mt-10">{{ $books->links() }}</div>
        @endif
    </div>
</x-layout>
