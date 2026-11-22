<?php

return [
    'disk' => env('BACKUP_DISK', 'backups'),

    'use_mysqldump' => env('BACKUP_USE_MYSQLDUMP', true),

    'daily_retention' => 14,

    'weekly_retention' => 8,

    'stale_hours' => 36,

    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
];
