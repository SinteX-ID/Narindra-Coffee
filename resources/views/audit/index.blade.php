<x-layouts.app title="Audit Log">
    <x-card>
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-[var(--color-muted)]">Audit</p>
            <h1 class="mt-1 text-2xl font-bold">Log Aktivitas</h1>
            <p class="mt-1 text-sm text-[var(--color-muted)]">Catatan ini hanya bisa dibaca, tidak diubah atau dihapus.</p>
        </div>

        <form method="GET" action="{{ route('audit.index') }}" class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="text-sm font-semibold">
                Aksi
                <select name="action" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action->value }}" @selected($filters['action'] === $action->value)>{{ $action->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">
                Pengguna
                <select name="user_id" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) $filters['user_id'] === (string) $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">
                Dari
                <input type="date" name="start" value="{{ $filters['start'] }}" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
            </label>
            <label class="text-sm font-semibold">
                Sampai
                <input type="date" name="end" value="{{ $filters['end'] }}" class="mt-1 h-11 w-full rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-sm">
            </label>
            <div class="flex items-end sm:col-span-2 lg:col-span-4">
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[var(--color-inverse)] px-5 text-sm font-semibold text-[var(--color-inverse-text)] sm:w-auto">
                    Terapkan Filter
                </button>
            </div>
        </form>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-[var(--color-border)] p-4 text-sm">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-card>

    <x-card>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold">Daftar Log</h2>
            <p class="text-sm text-[var(--color-muted)]">{{ $logs->total() }} entri</p>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b border-[var(--color-border)] text-xs uppercase text-[var(--color-muted)]">
                        <th class="py-2 pr-3">Waktu</th>
                        <th class="py-2 pr-3">Aksi</th>
                        <th class="py-2 pr-3">Pengguna</th>
                        <th class="py-2 pr-3">Entitas</th>
                        <th class="py-2 pr-3">IP</th>
                        <th class="py-2">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr class="border-b border-[var(--color-border)] align-top">
                            <td class="py-3 pr-3 whitespace-nowrap">
                                {{ $log->created_at?->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i') }}
                            </td>
                            <td class="py-3 pr-3 font-semibold">
                                {{ \App\Enums\AuditAction::tryFrom($log->action)?->label() ?? $log->action }}
                            </td>
                            <td class="py-3 pr-3">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="py-3 pr-3">
                                {{ $log->entity_type ? $log->entity_type.' #'.$log->entity_id : '-' }}
                            </td>
                            <td class="py-3 pr-3">{{ $log->ip ?: '-' }}</td>
                            <td class="py-3">
                                @if ($log->meta)
                                    <pre class="max-h-40 overflow-auto whitespace-pre-wrap break-words text-xs">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-sm text-[var(--color-muted)]">Belum ada log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </x-card>
</x-layouts.app>
