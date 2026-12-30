@props(['name', 'label', 'hint' => null, 'optional' => false])
<div>
    <label for="{{ $name }}" class="mb-1 block font-semibold">{{ $label }}@if ($optional) <span class="font-normal text-muted">(pilihan)</span>@endif</label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-ralat" @enderror {{ $attributes->class('input') }}>
    @endif
    @if ($hint)<p class="mt-1 text-sm text-muted">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-ralat" class="mt-1 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
</div>
