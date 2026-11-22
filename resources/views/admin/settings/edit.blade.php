<x-layouts.app :title="__('admin.settings')">
    <x-card>
        <h1 class="text-2xl font-bold">{{ __('admin.settings') }}</h1>
        <p class="mt-1 text-sm text-[var(--color-muted)]">Perubahan langsung berlaku tanpa deploy.</p>

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="mt-6 grid gap-4 md:grid-cols-2">
            @csrf
            @method('PUT')

            <x-input label="{{ __('admin.store_name') }}" name="store_name" :value="$settings['store_name']" required />
            <x-input label="{{ __('admin.store_phone') }}" name="store_phone" :value="$settings['store_phone']" />
            <x-input label="{{ __('admin.store_address') }}" name="store_address" :value="$settings['store_address']" />
            <x-select
                label="{{ __('admin.paper_width') }} (mm)"
                name="paper_width"
                :options="['58' => '58 mm', '80' => '80 mm']"
                :selected="$settings['paper_width']"
                required
            />            <label class="flex min-h-11 items-center gap-3 rounded-lg border border-[var(--color-border)] px-3 text-sm font-semibold">
                <input
                    type="checkbox"
                    name="auto_print_receipt"
                    value="1"
                    class="h-5 w-5"
                    @checked($settings['auto_print_receipt'] === '1')
                >
                {{ __('admin.auto_print_receipt') }}
            </label>

            <div>
                <x-input label="{{ __('admin.logo') }} (JPG/PNG/WebP, maks. 2 MB)" name="logo" type="file" accept="image/jpeg,image/png,image/webp" />
                @if ($settings['logo_path'])
                    <img src="{{ asset('storage/'.$settings['logo_path']) }}" alt="Logo toko" class="mt-2 h-16 w-16 rounded border border-[var(--color-border)] object-cover">
                @endif
            </div>

            <x-input label="{{ __('admin.denominations') }}" name="denominations" :value="$settings['denominations']" placeholder="100000, 50000, 20000" required />
            <x-input label="{{ __('admin.late_threshold') }}" name="late_threshold_minutes" type="number" :value="$settings['late_threshold_minutes']" min="0" max="1440" required />
            <x-input label="{{ __('admin.poll_interval') }}" name="poll_interval_seconds" type="number" :value="$settings['poll_interval_seconds']" min="1" max="60" required />

            <div class="md:col-span-2">
                <x-textarea label="{{ __('admin.receipt_footer') }}" name="receipt_footer" :value="$settings['receipt_footer']" />
            </div>

            <div class="flex flex-col gap-2 md:col-span-2 sm:flex-row">
                <x-button type="submit" x-bind:disabled="!online" data-critical>{{ __('admin.save') }}</x-button>
                <a href="{{ route('admin.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[var(--color-border)] px-5 text-sm font-semibold">
                    {{ __('admin.cancel') }}
                </a>
            </div>
        </form>
    </x-card>
</x-layouts.app>
