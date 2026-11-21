@props([
    'label' => null,
    'name' => '',
    'rows' => 3,
    'value' => null,
])

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
    @endif

    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        {{ $attributes->merge([
            'class' => 'w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2 text-base outline-none focus:ring-2 focus:ring-[var(--color-border)]',
        ]) }}
    >{{ old($name, $value) }}</textarea>

    @error($name)
        <p class="text-sm font-medium">{{ $message }}</p>
    @enderror
</div>
