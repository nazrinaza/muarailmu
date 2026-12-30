@php $west = \App\Enums\Region::Barat; $east = \App\Enums\Region::Timur; $pickup = config('shop.pickup_address'); @endphp
<x-layout title="Checkout" noindex>
    <div class="wrap py-12">
        <h1 class="mb-6" style="font-size: var(--t-h2)">Checkout</h1>
        <x-notice />
        @unless ($ready)
            <p class="mb-6 rounded-control border border-warning bg-surface p-4 font-semibold text-warning">Pembayaran dalam talian belum dibuka. <a href="{{ route('contact') }}" class="underline">Hubungi kami</a> untuk membuat pesanan.</p>
        @endunless
        <form method="POST" action="{{ route('checkout.store') }}" novalidate data-checkout data-quotes="{{ $quotes->toJson() }}" @if ($ready) data-ready @endif class="grid gap-10 lg:grid-cols-[3fr_2fr] lg:gap-16">
            @csrf
            <div class="grid gap-10">
                <fieldset class="grid gap-5">
                    <legend class="mb-4 font-heading text-xl text-heading">Maklumat pembeli</legend>
                    <x-field name="buyer_name" label="Nama penuh" autocomplete="name" required />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-field name="buyer_email" label="Emel" type="email" autocomplete="email" required hint="Resit dihantar ke sini." />
                        <x-field name="buyer_phone" label="Telefon" type="tel" autocomplete="tel" required hint="Contoh: 012-345 6789" />
                    </div>
                </fieldset>

                @if ($pickup)
                    <fieldset class="grid gap-3">
                        <legend class="mb-4 font-heading text-xl text-heading">Cara terima</legend>
                        <label class="flex min-h-11 items-center gap-3"><input type="radio" name="delivery_method" value="pos" @checked(old('delivery_method', 'pos') === 'pos')> Pos ke alamat saya</label>
                        <label class="flex min-h-11 items-center gap-3"><input type="radio" name="delivery_method" value="ambil" @checked(old('delivery_method') === 'ambil')> Ambil sendiri di {{ $pickup }}</label>
                    </fieldset>
                @endif

                <fieldset class="grid gap-5" data-address>
                    <legend class="mb-4 font-heading text-xl text-heading">Alamat penghantaran</legend>
                    <x-field name="address_line1" label="Alamat" autocomplete="address-line1" />
                    <x-field name="address_line2" label="Alamat baris 2" autocomplete="address-line2" optional />
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-field name="postcode" label="Poskod" inputmode="numeric" maxlength="5" autocomplete="postal-code" />
                        <x-field name="city" label="Bandar" autocomplete="address-level2" />
                        <x-field name="state" label="Negeri">
                            <select id="state" name="state" autocomplete="address-level1" class="input" @error('state') aria-invalid="true" aria-describedby="state-ralat" @enderror>
                                <option value="">Pilih negeri</option>
                                @foreach (\App\Enums\Region::STATES as $state)<option @selected(old('state') === $state)>{{ $state }}</option>@endforeach
                            </select>
                        </x-field>
                    </div>
                </fieldset>

                <label class="flex items-start gap-3"><input type="checkbox" name="marketing_consent" value="1" class="mt-1.5" @checked(old('marketing_consent'))> <span>Hantar makluman kitab dan program baharu kepada saya. Anda boleh berhenti pada bila-bila masa.</span></label>
            </div>

            <aside class="self-start rounded-card border border-divider bg-surface p-6">
                <h2 class="mb-4 text-xl">Ringkasan pesanan</h2>
                <ul class="grid gap-3">
                    @foreach ($cart->lines() as $line)
                        <li class="flex justify-between gap-4"><span>{{ $line->book->title }} <span class="text-muted">x {{ $line->quantity }}</span></span>
                            <span class="shrink-0" data-line data-barat="{{ $line->book->price($west) * $line->quantity }}" data-timur="{{ $line->book->price($east) * $line->quantity }}"><x-rm :sen="$line->book->price($west) * $line->quantity" /></span></li>
                    @endforeach
                </ul>
                <dl class="mt-5 grid gap-2 border-t border-divider pt-5" aria-live="polite">
                    <div class="flex justify-between"><dt>Jumlah kitab</dt><dd data-subtotal><x-rm :sen="$quotes['barat']['subtotal']" /></dd></div>
                    <div class="flex justify-between"><dt>Pos</dt><dd data-shipping>Pilih negeri</dd></div>
                    <div class="flex justify-between text-lg font-bold text-heading"><dt>Jumlah bayaran</dt><dd data-total><x-rm :sen="$quotes['barat']['subtotal']" /></dd></div>
                </dl>
                <p data-region-note hidden class="mt-3 text-sm text-muted">Harga dikemas kini untuk Sabah, Sarawak dan Labuan.</p>
                <x-button type="submit" data-pay class="mt-6 w-full" :disabled="! $ready">Teruskan ke bayaran</x-button>
                <p class="mt-4 text-sm text-muted">Bayaran melalui SecurePay. Kitab ditahan untuk anda selama {{ config('shop.hold_minutes') }} minit. Dengan membayar, anda bersetuju dengan <a href="{{ route('policies.terms') }}" class="link">terma jualan</a>.</p>
            </aside>
        </form>
    </div>
</x-layout>
