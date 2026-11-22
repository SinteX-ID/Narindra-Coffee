<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Membuat backup database .sql.gz dan membersihkan backup lama';

    public function handle(BackupService $backups): int
    {
        try {
            $filename = $backups->run();

            $this->info('Backup dibuat: '.$filename);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
