<x-layouts.app :title="$title">
    <x-card>
        <h1 class="text-2xl font-bold">{{ $title }}</h1>

        <form method="POST" action="{{ $action }}" class="mt-6 grid gap-4 md:grid-cols-2">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <x-input label="{{ __('admin.name') }}" name="name" :value="$user->name" required />
            <x-input label="{{ __('admin.username') }}" name="username" :value="$user->username" required />

            @if ($method === 'POST')
                <x-input label="{{ __('admin.password') }}" name="password" type="password" autocomplete="new-password" required />
                <x-input label="Ulangi password" name="password_confirmation" type="password" autocomplete="new-password" required />
            @endif

            <x-select
                label="{{ __('admin.role') }}"
                name="role"
                :options="collect($roles)->mapWithKeys(fn (\App\Enums\Role $role) => [$role->value => $role->label()])->toArray()"
                :selected="$user->role?->value"
                required
            />

            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="is_active" value="1" class="h-5 w-5" @checked(old('is_active', $user->is_active))>
                {{ __('admin.active') }}
            </label>

            <div class="flex flex-col gap-2 md:col-span-2 sm:flex-row">
                <x-button type="submit" x-bind:disabled="!online" data-critical>{{ __('admin.save') }}</x-button>
                <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold">
                    {{ __('admin.cancel') }}
                </a>
            </div>
        </form>
    </x-card>
</x-layouts.app>
