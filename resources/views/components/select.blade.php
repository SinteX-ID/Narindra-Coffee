@props([
    'label' => null,
    'name' => '',
    'options' => [],
    'selected' => null,
])

@php
    $selectedValue = old($name, $selected);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
    @endif

    <select
        id="{{ $name }}"
        name="{{ $name }}"
        @error($name) aria-invalid="true" aria-describedby="error-{{ $name }}" @enderror
        {{ $attributes->merge([
            'class' => 'min-h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-base outline-none focus:ring-2 focus:ring-[var(--color-border)]',
        ]) }}
    >
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $selectedValue === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach
    </select>

    @error($name)
        <p id="error-{{ $name }}" class="text-sm font-medium" role="alert">{{ $message }}</p>
    @enderror
</div>
