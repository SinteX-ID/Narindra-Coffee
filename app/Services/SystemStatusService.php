<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class SystemStatusService
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly InstallerService $installer,
    ) {}

    /** @return array<string, mixed> */
    public function report(): array
    {
        $driver = (string) config('database.default');
        $database = (string) config('database.connections.'.$driver.'.database', '-');

        try {
            DB::connection()->getPdo();
            $connected = true;
        } catch (Throwable) {
            $connected = false;
        }

        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());
        $percent = $free !== false && $total !== false && $total > 0
            ? (int) round(($free / $total) * 100)
            : null;

        return [
            'version' => (string) config('app.version', '1.0.0'),
            'php_version' => PHP_VERSION,
            'environment' => (string) config('app.env'),
            'debug' => (bool) config('app.debug'),
            'database' => [
                'driver' => $driver,
                'name' => $database,
                'connected' => $connected,
            ],
            'disk' => [
                'free' => $free === false ? null : (int) $free,
                'total' => $total === false ? null : (int) $total,
                'percent' => $percent,
            ],
            'last_backup' => $this->backups->latest(),
            'backup_stale' => $this->backups->isStale(),
            'requirements' => $this->installer->requirements(),
        ];
    }
}
