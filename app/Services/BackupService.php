<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class BackupService
{
    public function disk(): Filesystem
    {
        return Storage::disk((string) config('backup.disk', 'backups'));
    }

    public function run(): string
    {
        $filename = 'backup-'.now()->format('Y-m-d_His').'-'.Str::lower(Str::random(6)).'.sql.gz';

        $sql = $this->canUseMysqldump()
            ? $this->dumpWithMysqldump()
            : $this->dumpWithPdo();

        $this->disk()->put($filename, gzencode($sql, 6));
        $this->prune();

        return $filename;
    }

    /** @return array<int, array{path: string, name: string, size: int, created_at: Carbon}> */
    public function all(): array
    {
        return collect($this->disk()->files())
            ->filter(fn (string $path): bool => $this->parseDate($path) !== null)
            ->map(fn (string $path): array => [
                'path' => $path,
                'name' => basename($path),
                'size' => (int) $this->disk()->size($path),
                'created_at' => $this->parseDate($path),
            ])
            ->sortByDesc('created_at')
            ->values()
            ->all();
    }

    /** @return array{path: string, name: string, size: int, created_at: Carbon}|null */
    public function latest(): ?array
    {
        return $this->all()[0] ?? null;
    }

    public function isStale(): bool
    {
        $latest = $this->latest();

        if ($latest === null) {
            return true;
        }

        return $latest['created_at']->lt(now()->subHours((int) config('backup.stale_hours', 36)));
    }

    public function prune(): int
    {
        $dailyLimit = max(1, (int) config('backup.daily_retention', 14));
        $weeklyLimit = max(1, (int) config('backup.weekly_retention', 8));
        $dailySeen = [];
        $weeklySeen = [];
        $keep = [];

        foreach ($this->all() as $file) {
            $day = $file['created_at']->toDateString();
            $week = $file['created_at']->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $shouldKeep = false;

            if (count($dailySeen) < $dailyLimit && ! isset($dailySeen[$day])) {
                $dailySeen[$day] = true;
                $shouldKeep = true;
            }

            if (count($weeklySeen) < $weeklyLimit && ! isset($weeklySeen[$week])) {
                $weeklySeen[$week] = true;
                $shouldKeep = true;
            }

            if ($shouldKeep) {
                $keep[] = $file['path'];
            }
        }

        $deleted = 0;

        foreach ($this->all() as $file) {
            if (! in_array($file['path'], $keep, true)) {
                $this->disk()->delete($file['path']);
                $deleted++;
            }
        }

        return $deleted;
    }

    public static function humanSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / (1024 * 1024), 1).' MB';
    }

    private function canUseMysqldump(): bool
    {
        if (! (bool) config('backup.use_mysqldump', true)) {
            return false;
        }

        if (config('database.default') !== 'mysql') {
            return false;
        }

        try {
            (new Process([(string) config('backup.mysqldump_path', 'mysqldump'), '--version'], null, null, 10))->mustRun();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function dumpWithMysqldump(): string
    {
        /** @var array{host: string, port: int|string, database: string, username: string, password: string} $config */
        $config = config('database.connections.mysql');
        $defaults = tempnam(sys_get_temp_dir(), 'narindra-mycnf-');

        if ($defaults === false) {
            throw new RuntimeException('Gagal membuat file konfigurasi sementara mysqldump.');
        }

        $contents = "[client]\nuser=".$this->cleanCredential((string) $config['username'])."\n";

        if ($config['password'] !== '') {
            $contents .= 'password='.$this->cleanCredential((string) $config['password'])."\n";
        }

        file_put_contents($defaults, $contents);
        chmod($defaults, 0600);

        try {
            $process = new Process([
                (string) config('backup.mysqldump_path', 'mysqldump'),
                '--defaults-extra-file='.$defaults,
                '--host='.(string) $config['host'],
                '--port='.(string) $config['port'],
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                '--no-tablespaces',
                '--default-character-set=utf8mb4',
                (string) $config['database'],
            ], null, null, 300);

            $process->mustRun();
            $sql = $process->getOutput();

            if (! str_contains($sql, 'CREATE TABLE')) {
                throw new RuntimeException('Hasil mysqldump tidak berisi struktur tabel.');
            }

            return $sql;
        } finally {
            @unlink($defaults);
        }
    }

    private function dumpWithPdo(): string
    {
        $pdo = DB::connection()->getPdo();
        $driver = (string) config('database.default');
        $mysql = $driver === 'mysql';

        $tables = $mysql
            ? $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN)
            : $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_COLUMN);

        $sql = '-- Backup database Narindra POS'."\n";
        $sql .= '-- Dibuat: '.now()->toIso8601String()."\n\n";

        if ($mysql) {
            $sql .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
        } else {
            $sql .= "BEGIN TRANSACTION;\n\n";
        }

        foreach ($tables as $table) {
            $table = (string) $table;
            $quotedTable = $this->quoteIdentifier($table, $mysql);

            if ($mysql) {
                $statement = $pdo->query('SHOW CREATE TABLE '.$quotedTable);
                $create = $statement === false ? null : $statement->fetch(\PDO::FETCH_NUM);
                $createSql = is_array($create) ? (string) ($create[1] ?? '') : '';
            } else {
                $statement = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?");
                $statement->execute([$table]);
                $createSql = (string) $statement->fetchColumn();
            }

            $sql .= '-- Table: '.$table."\n";
            $sql .= 'DROP TABLE IF EXISTS '.$quotedTable.";\n";
            $sql .= $createSql.";\n\n";

            $rows = $pdo->query('SELECT * FROM '.$quotedTable)->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $columns = array_map(
                    fn (string $column): string => $this->quoteIdentifier($column, $mysql),
                    array_keys($row),
                );
                $values = array_map(
                    fn (mixed $value): string => $this->quoteValue($value, $pdo, $mysql),
                    array_values($row),
                );

                $sql .= 'INSERT INTO '.$quotedTable.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n";
            }

            $sql .= "\n";
        }

        $sql .= $mysql ? "SET FOREIGN_KEY_CHECKS=1;\n" : "COMMIT;\n";

        return $sql;
    }

    private function quoteIdentifier(string $identifier, bool $mysql): string
    {
        $safe = str_replace($mysql ? '`' : '"', '', $identifier);

        return $mysql ? '`'.$safe.'`' : '"'.$safe.'"';
    }

    private function quoteValue(mixed $value, \PDO $pdo, bool $mysql): string
    {
        if ($value === null) {
            return 'NULL';
        }

        $string = (string) $value;

        if (! mb_check_encoding($string, 'UTF-8') || (! ctype_print($string) && $string !== '')) {
            $hex = bin2hex($string);

            return $mysql ? '0x'.$hex : "X'".$hex."'";
        }

        return $pdo->quote($string);
    }

    private function cleanCredential(string $value): string
    {
        return str_replace(["\n", "\r"], '', $value);
    }

    private function parseDate(string $path): ?Carbon
    {
        if (! preg_match('/backup-(\d{4}-\d{2}-\d{2}_\d{6})-[a-z0-9]+\.sql\.gz$/', basename($path), $matches)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d_His', $matches[1], 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }
    }
}
