<form method="POST" action="{{ route('admin.users.password', $user) }}" class="mt-3 grid gap-3 sm:grid-cols-2 sm:items-end">
    @csrf
    @method('PATCH')

    <x-input label="Password baru" name="password" type="password" autocomplete="new-password" required />
    <x-input label="Ulangi password" name="password_confirmation" type="password" autocomplete="new-password" required />

    <x-button type="submit" x-bind:disabled="!online" data-critical class="sm:col-span-2">{{ __('admin.reset_password') }}</x-button>
</form>
