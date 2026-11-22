<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class InstallerService
{
    public function __construct(
        private readonly ImageUploadService $images,
        private readonly SettingService $settings,
    ) {}

    public function envPath(): string
    {
        return (string) (config('installer.env_path') ?: base_path('.env'));
    }

    public function markerPath(): string
    {
        return (string) (config('installer.marker_path') ?: storage_path('app/installed'));
    }

    /** @return array<int, array{label: string, ok: bool, detail: string}> */
    public function requirements(): array
    {
        $extensions = [
            'pdo', 'pdo_mysql', 'openssl', 'mbstring', 'tokenizer',
            'xml', 'ctype', 'json', 'fileinfo', 'zlib', 'gd',
        ];

        $checks = [
            [
                'label' => 'Versi PHP 8.3 atau lebih baru',
                'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
                'detail' => 'PHP '.PHP_VERSION,
            ],
            [
                'label' => 'Ekstensi PHP wajib',
                'ok' => collect($extensions)->every(fn (string $extension): bool => extension_loaded($extension)),
                'detail' => implode(', ', array_filter($extensions, fn (string $extension): bool => ! extension_loaded($extension)) ?: ['semua tersedia']),
            ],
            [
                'label' => 'Fungsi kompresi gzip',
                'ok' => function_exists('gzencode'),
                'detail' => function_exists('gzencode') ? 'gzencode tersedia' : 'gzencode tidak tersedia',
            ],
        ];

        foreach ([
            'storage' => storage_path(),
            'storage/framework' => storage_path('framework'),
            'storage/framework/views' => storage_path('framework/views'),
            'storage/framework/cache' => storage_path('framework/cache'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
            'direktori aplikasi' => base_path(),
        ] as $label => $path) {
            $writable = (file_exists($path) && is_writable($path)) || (! file_exists($path) && is_writable(dirname($path)));

            $checks[] = [
                'label' => 'Dapat menulis '.$label,
                'ok' => $writable,
                'detail' => $writable ? 'Dapat ditulis' : 'Tidak dapat ditulis',
            ];
        }

        return $checks;
    }

    public function isInstalled(): bool
    {
        if (File::exists($this->markerPath())) {
            return true;
        }

        try {
            return Schema::hasTable('users') && User::query()->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array<string, mixed> $data */
    public function install(array $data, ?UploadedFile $logo = null): void
    {
        if ($this->isInstalled()) {
            throw new RuntimeException('Aplikasi sudah terpasang.');
        }

        $this->configureDatabase($data);
        $this->testConnection();
        $this->writeEnv($data);

        Artisan::call('optimize:clear');
        Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);

        if (User::query()->where('username', $data['admin_username'])->exists()) {
            throw ValidationException::withMessages([
                'admin_username' => 'Username tersebut sudah dipakai.',
            ]);
        }

        User::query()->create([
            'name' => $data['admin_name'],
            'username' => $data['admin_username'],
            'password' => $data['admin_password'],
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        $logoPath = $logo ? $this->images->store($logo, 'settings') : null;

        $defaults = [
            'store_name' => $data['store_name'],
            'store_address' => $data['store_address'] ?? '',
            'store_phone' => $data['store_phone'] ?? '',
            'logo_path' => $logoPath,
            'receipt_footer' => 'Terima kasih telah berkunjung.',
            'paper_width' => '58',
            'auto_print_receipt' => '0',
            'denominations' => json_encode([100000, 50000, 20000, 10000, 5000, 2000, 1000]),
            'late_threshold_minutes' => '10',
            'poll_interval_seconds' => '4',
            'catalog_version' => '1',
        ];

        foreach ($defaults as $key => $value) {
            $this->settings->set($key, $value);
        }

        if (! empty($data['sample_menu'])) {
            Artisan::call('db:seed', ['--class' => CategorySeeder::class, '--force' => true]);
            Artisan::call('db:seed', ['--class' => ProductSeeder::class, '--force' => true]);
        }

        File::ensureDirectoryExists(dirname($this->markerPath()));
        File::put($this->markerPath(), json_encode([
            'installed_at' => now()->toIso8601String(),
            'store_name' => $data['store_name'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        Cache::flush();
    }

    /** @param array<string, mixed> $data */
    private function configureDatabase(array $data): void
    {
        $connection = (string) ($data['connection'] ?? 'mysql');

        if ($connection === 'sqlite') {
            $database = (string) $data['database'];
            File::ensureDirectoryExists(dirname($database));

            if ($database !== ':memory:' && ! File::exists($database)) {
                File::put($database, '');
            }

            config()->set('database.default', 'sqlite');
            config()->set('database.connections.sqlite.database', $database);
            DB::purge('sqlite');
            DB::reconnect('sqlite');

            return;
        }

        config()->set('database.default', 'mysql');
        config()->set('database.connections.mysql.host', $data['host']);
        config()->set('database.connections.mysql.port', (int) $data['port']);
        config()->set('database.connections.mysql.database', $data['database']);
        config()->set('database.connections.mysql.username', $data['username']);
        config()->set('database.connections.mysql.password', $data['password'] ?? '');
        DB::purge('mysql');
        DB::reconnect('mysql');
    }

    private function testConnection(): void
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'database' => 'Koneksi database gagal: '.$exception->getMessage(),
            ]);
        }
    }

    /** @param array<string, mixed> $data */
    private function writeEnv(array $data): void
    {
        $path = $this->envPath();
        $source = File::exists($path) ? File::get($path) : (string) File::get(base_path('.env.example'));
        $lines = preg_split('/\r\n|\r|\n/', $source) ?: [];

        $values = [
            'APP_NAME' => $data['store_name'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_URL' => $data['app_url'] ?? config('app.url'),
            'APP_KEY' => 'base64:'.base64_encode(app('encrypter')->generateKey((string) config('app.cipher', 'AES-256-CBC'))),
            'APP_LOCALE' => 'id',
            'APP_FALLBACK_LOCALE' => 'id',
            'APP_TIMEZONE' => 'Asia/Jakarta',
            'DB_CONNECTION' => $data['connection'],
            'DB_HOST' => $data['host'] ?? '',
            'DB_PORT' => $data['port'] ?? '',
            'DB_DATABASE' => $data['database'],
            'DB_USERNAME' => $data['username'] ?? '',
            'DB_PASSWORD' => $data['password'] ?? '',
            'CACHE_STORE' => 'database',
            'SESSION_DRIVER' => 'file',
            'SESSION_SECURE_COOKIE' => 'true',
            'FILESYSTEM_DISK' => 'public',
        ];

        foreach ($values as $key => $value) {
            $lines = $this->replaceEnvLine($lines, $key, (string) $value);
        }

        File::put($path, implode(PHP_EOL, $lines).PHP_EOL);
        @chmod($path, 0600);
    }

    /** @param array<int, string> $lines @return array<int, string> */
    private function replaceEnvLine(array $lines, string $key, string $value): array
    {
        $replaced = false;

        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*'.preg_quote($key, '/').'\s*=/', $line)) {
                $lines[$index] = $key.'='.$this->formatEnvValue($value);
                $replaced = true;
            }
        }

        if (! $replaced) {
            $lines[] = $key.'='.$this->formatEnvValue($value);
        }

        return $lines;
    }

    private function formatEnvValue(string $value): string
    {
        if (preg_match('/^[A-Za-z0-9_.@:\/+=~-]+$/', $value)) {
            return $value;
        }

        $escaped = str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value);

        return '"'.$escaped.'"';
    }
}
