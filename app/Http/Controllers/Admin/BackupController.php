<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(BackupService $backups): View
    {
        return view('admin.backups.index', [
            'backups' => $backups->all(),
            'stale' => $backups->isStale(),
            'staleHours' => (int) config('backup.stale_hours', 36),
        ]);
    }

    public function store(BackupService $backups): RedirectResponse
    {
        try {
            $filename = $backups->run();

            return redirect()->route('admin.backups.index')
                ->with('status', 'Backup berhasil dibuat: '.$filename);
        } catch (Throwable $exception) {
            return redirect()->route('admin.backups.index')
                ->with('error', 'Backup gagal: '.$exception->getMessage());
        }
    }

    public function download(string $backup, BackupService $backups): StreamedResponse|Response
    {
        abort_unless(preg_match('/^backup-\d{4}-\d{2}-\d{2}_\d{6}-[a-z0-9]+\.sql\.gz$/', $backup) === 1, 404);
        abort_unless($backups->disk()->exists($backup), 404);

        return $backups->disk()->download($backup, null, [
            'Content-Type' => 'application/gzip',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
