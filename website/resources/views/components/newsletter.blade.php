<section id="buletin" class="scroll-mt-6 border-t border-divider bg-surface">
    <div class="wrap grid gap-8 py-14 lg:grid-cols-2 lg:items-center lg:py-20">
        <div>
            <h2 style="font-size: var(--t-h2)">Buletin Muara Ilmu</h2>
            <p class="mt-3 max-w-lg">Kitab baharu, jadual majlis ilmu dan tulisan pilihan, terus ke emel anda. Anda boleh berhenti pada bila-bila masa.</p>
        </div>
        @if (session('buletin'))
            <p role="status" class="rounded-control border border-success p-4 font-semibold text-success">{{ session('buletin') }}</p>
        @else
            @php $error = $errors->buletin->first('buletin_emel'); @endphp
            <form method="POST" action="{{ route('newsletter.store') }}" novalidate>
                @csrf
                <label for="buletin_emel" class="mb-1 block font-semibold">Emel anda</label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input id="buletin_emel" name="buletin_emel" type="email" autocomplete="email" required maxlength="150" value="{{ old('buletin_emel') }}" class="input sm:flex-1" @if ($error) aria-invalid="true" aria-describedby="buletin-ralat" @endif>
                    <x-button type="submit">Langgan</x-button>
                </div>
                @if ($error)<p id="buletin-ralat" role="alert" class="mt-1 text-sm font-semibold text-danger">{{ $error }}</p>@endif
                <div class="sr-only" aria-hidden="true"><label>Biarkan kosong <input name="laman_web" tabindex="-1" autocomplete="off"></label></div>
                <p class="mt-2 text-sm text-muted">Kami akan menghantar satu emel pengesahan dahulu. Baca <a href="{{ route('policies.privacy') }}" class="link">dasar privasi</a>.</p>
            </form>
        @endif
    </div>
</section>
