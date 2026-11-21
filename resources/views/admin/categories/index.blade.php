<x-layouts.app :title="__('admin.categories')">
    <div class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold">{{ __('admin.categories') }}</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">Atur urutan dan status kategori menu.</p>
                </div>
                <a href="{{ route('admin.categories.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)]">
                    + {{ __('admin.add') }} {{ __('admin.categories') }}
                </a>
            </div>
        </x-card>

        <div class="space-y-3 md:hidden">
            @forelse ($categories as $category)
                <x-card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-bold">{{ $category->name }}</p>
                            <p class="mt-1 text-xs text-[var(--color-muted)]">
                                {{ __('admin.order') }}: {{ $category->sort_order }} ·
                                {{ $category->is_active ? __('admin.active') : 'Nonaktif' }}
                            </p>
                        </div>
                        <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-3 text-sm font-semibold">
                            {{ __('admin.edit') }}
                        </a>
                    </div>
                </x-card>
            @empty
                <x-empty-state :title="__('admin.empty')" />
            @endforelse
        </div>

        <x-card class="hidden md:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[var(--color-border)]">
                        <tr>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.name') }}</th>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.order') }}</th>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.status') }}</th>
                            <th class="py-3 font-semibold">{{ __('admin.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr class="border-b border-[var(--color-border)] last:border-0">
                                <td class="py-3 pr-4 font-semibold">{{ $category->name }}</td>
                                <td class="py-3 pr-4">{{ $category->sort_order }}</td>
                                <td class="py-3 pr-4">{{ $category->is_active ? __('admin.active') : 'Nonaktif' }}</td>
                                <td class="py-3">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border)] px-4 font-semibold">
                                        {{ __('admin.edit') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-[var(--color-muted)]">{{ __('admin.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $categories->links() }}
    </div>
</x-layouts.app>
