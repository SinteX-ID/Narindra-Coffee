<x-layouts.app :title="$title">
    <x-card>
        <h1 class="text-2xl font-bold">{{ $title }}</h1>

        <form method="POST" action="{{ $action }}" class="mt-6 space-y-4">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <x-input label="{{ __('admin.name') }}" name="name" :value="$category->name" required />

            <x-input label="{{ __('admin.order') }}" name="sort_order" type="number" :value="$category->sort_order" min="0" required />

            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_active" value="1" class="h-5 w-5" @checked(old('is_active', $category->is_active))>
                {{ __('admin.active') }}
            </label>

            <div class="flex flex-col gap-2 pt-2 sm:flex-row">
                <x-button type="submit" x-bind:disabled="!online" data-critical>{{ __('admin.save') }}</x-button>
                <a href="{{ route('admin.categories.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold">
                    {{ __('admin.cancel') }}
                </a>
            </div>
        </form>
    </x-card>
</x-layouts.app>
