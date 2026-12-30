@if (session('status'))
    <p role="status" class="mb-6 rounded-control border border-success bg-surface p-4 font-semibold text-success">{{ session('status') }}</p>
@endif
@error('cart')
    <p role="alert" class="mb-6 rounded-control border border-danger bg-surface p-4 font-semibold text-danger">{{ $message }}</p>
@enderror
