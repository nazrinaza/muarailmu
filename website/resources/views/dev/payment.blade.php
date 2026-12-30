<x-layout title="Simulator bayaran" noindex>
    <div class="wrap max-w-xl! py-16">
        <h1 class="text-2xl">Simulator bayaran</h1>
        <p class="mt-3">Ini bukan SecurePay. Halaman ini hanya wujud di komputer pembangun dan tiada wang terlibat.</p>
        <p class="mt-6 text-xl font-bold">{{ $fields['order_number'] ?? '' }}: RM{{ $fields['transaction_amount'] ?? '' }}</p>
        <form method="POST" action="{{ route('dev.finish') }}" class="mt-6 flex flex-wrap gap-3">
            <input type="hidden" name="order_number" value="{{ $fields['order_number'] ?? '' }}">
            <x-button type="submit" name="result" value="berjaya">Bayaran berjaya</x-button>
            <x-button type="submit" name="result" value="gagal" variant="outline">Bayaran gagal</x-button>
            <x-button type="submit" name="result" value="lewat" variant="outline">Callback belum sampai</x-button>
        </form>
    </div>
</x-layout>
