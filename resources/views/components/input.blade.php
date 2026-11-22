@props([
    'label' => null,
    'name' => '',
    'type' => 'text',
    'value' => null,
])

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @error($name) aria-invalid="true" aria-describedby="error-{{ $name }}" @enderror
        {{ $attributes->merge([
            'class' => 'min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-base outline-none focus:ring-2 focus:ring-[var(--color-border)]',
        ]) }}
    >

    @error($name)
        <p id="error-{{ $name }}" class="text-sm font-medium" role="alert">{{ $message }}</p>
    @enderror
</div>
