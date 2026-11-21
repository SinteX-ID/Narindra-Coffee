<x-layouts.app :title="__('admin.dashboard')">
    <x-card>
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Admin</p>
        <h1 class="mt-1 text-2xl font-bold">{{ __('admin.dashboard') }}</h1>
        <p class="mt-2 text-sm text-[var(--color-muted)]">
            Kelola menu, pengguna, dan pengaturan toko. Perubahan langsung terbaca oleh Kasir.
        </p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('admin.categories.index') }}" class="flex min-h-28 flex-col justify-between rounded-lg border border-[var(--color-border)] p-4 hover:bg-[var(--color-bg)]">
                <span class="text-sm font-semibold">{{ __('admin.categories') }}</span>
                <span class="text-2xl font-bold">{{ $categoryCount }}</span>
            </a>
            <a href="{{ route('admin.products.index') }}" class="flex min-h-28 flex-col justify-between rounded-lg border border-[var(--color-border)] p-4 hover:bg-[var(--color-bg)]">
                <span class="text-sm font-semibold">{{ __('admin.products') }}</span>
                <span class="text-2xl font-bold">{{ $productCount }}</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="flex min-h-28 flex-col justify-between rounded-lg border border-[var(--color-border)] p-4 hover:bg-[var(--color-bg)]">
                <span class="text-sm font-semibold">{{ __('admin.users') }}</span>
                <span class="text-2xl font-bold">{{ $userCount }}</span>
            </a>
            <a href="{{ route('admin.settings.edit') }}" class="flex min-h-28 flex-col justify-between rounded-lg border border-[var(--color-border)] p-4 hover:bg-[var(--color-bg)]">
                <span class="text-sm font-semibold">{{ __('admin.settings') }}</span>
                <span class="text-sm text-[var(--color-muted)]">v{{ $catalogVersion }}</span>
            </a>
        </div>
    </x-card>
</x-layouts.app>
