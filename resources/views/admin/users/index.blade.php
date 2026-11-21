<x-layouts.app :title="__('admin.users')">
    <div class="space-y-5">
        <x-card>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold">{{ __('admin.users') }}</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">Kelola akun dan hak akses.</p>
                </div>
                <a href="{{ route('admin.users.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)]">
                    + {{ __('admin.add') }} {{ __('admin.users') }}
                </a>
            </div>
        </x-card>

        <div class="space-y-3 md:hidden">
            @forelse ($users as $user)
                <x-card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-bold">{{ $user->name }}</p>
                            <p class="mt-0.5 text-sm text-[var(--color-muted)]">{{ $user->username }} · {{ $user->role->label() }}</p>
                            <p class="mt-0.5 text-xs">{{ $user->is_active ? __('admin.active') : 'Nonaktif' }}</p>
                        </div>
                        <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-3 text-sm font-semibold">
                            {{ __('admin.edit') }}
                        </a>
                    </div>

                    <details class="mt-4 border-t border-[var(--color-border)] pt-3">
                        <summary class="flex min-h-11 cursor-pointer items-center text-sm font-semibold">{{ __('admin.reset_password') }}</summary>
                        @include('admin.users.partials.password-form', ['user' => $user])
                    </details>

                    @if ($user->is(auth()->user()))
                        <p class="mt-2 text-xs text-[var(--color-muted)]">Akun sendiri tidak bisa dihapus.</p>
                    @else
                        <div class="mt-2">
                            <x-modal-confirm
                                :title="'Hapus '.$user->name.'?'"
                                trigger="{{ __('admin.delete') }}"
                                label="Ya, hapus"
                                :action="route('admin.users.destroy', $user)"
                                method="DELETE"
                            >
                                Pengguna dengan transaksi tidak bisa dihapus, hanya dinonaktifkan.
                            </x-modal-confirm>
                        </div>
                    @endif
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
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.username') }}</th>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.role') }}</th>
                            <th class="py-3 pr-4 font-semibold">{{ __('admin.status') }}</th>
                            <th class="py-3 font-semibold">{{ __('admin.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="border-b border-[var(--color-border)] last:border-0">
                                <td class="py-3 pr-4 font-semibold">{{ $user->name }}</td>
                                <td class="py-3 pr-4">{{ $user->username }}</td>
                                <td class="py-3 pr-4">{{ $user->role->label() }}</td>
                                <td class="py-3 pr-4">{{ $user->is_active ? __('admin.active') : 'Nonaktif' }}</td>
                                <td class="py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--color-border)] px-4 font-semibold">
                                            {{ __('admin.edit') }}
                                        </a>
                                        <details>
                                            <summary class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-[var(--color-border)] px-4 font-semibold">
                                                {{ __('admin.reset_password') }}
                                            </summary>
                                            @include('admin.users.partials.password-form', ['user' => $user])
                                        </details>
                                        @unless ($user->is(auth()->user()))
                                            <x-modal-confirm
                                                :title="'Hapus '.$user->name.'?'"
                                                trigger="{{ __('admin.delete') }}"
                                                label="Ya, hapus"
                                                :action="route('admin.users.destroy', $user)"
                                                method="DELETE"
                                            >
                                                Pengguna dengan transaksi tidak bisa dihapus, hanya dinonaktifkan.
                                            </x-modal-confirm>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-[var(--color-muted)]">{{ __('admin.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $users->links() }}
    </div>
</x-layouts.app>
