<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('backups');
    Carbon::setTestNow('2026-11-22 10:30:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('membuat backup gzip yang berisi struktur dan data', function () {
    User::factory()->create([
        'name' => 'Kasir Backup',
        'username' => 'kasirbackup',
    ]);

    $this->artisan('backup:database')->assertSuccessful();

    $files = Storage::disk('backups')->files();
    expect($files)->toHaveCount(1);

    $raw = Storage::disk('backups')->get($files[0]);
    expect(substr((string) $raw, 0, 2))->toBe("\x1F\x8B");

    $sql = gzdecode((string) $raw);
    expect($sql)->toBeString()
        ->toContain('CREATE TABLE "users"')
        ->toContain('INSERT INTO "users"')
        ->toContain('kasirbackup');
});

it('menjaga retensi 14 backup harian dan 8 mingguan', function () {
    for ($day = 0; $day < 40; $day++) {
        $stamp = Carbon::parse('2026-11-22')->subDays($day)->format('Y-m-d').'_120000';
        Storage::disk('backups')->put(
            'backup-'.$stamp.'-'.str_pad((string) $day, 6, '0', STR_PAD_LEFT).'.sql.gz',
            'isi backup',
        );
    }

    expect(Storage::disk('backups')->files())->toHaveCount(40);

    $deleted = app(BackupService::class)->prune();
    $remaining = collect(Storage::disk('backups')->files());

    expect($deleted)->toBeGreaterThan(0)
        ->and($remaining)->toHaveCount(40 - $deleted)
        ->and($remaining->count())->toBeLessThanOrEqual(22)
        ->and($remaining->contains(fn (string $path): bool => str_contains($path, '2026-11-22_120000')))->toBeTrue()
        ->and($remaining->contains(fn (string $path): bool => str_contains($path, '2026-10-14_120000')))->toBeFalse();
});

it('mendeteksi backup kosong dan backup terbaru', function () {
    /** @var BackupService $backups */
    $backups = app(BackupService::class);

    expect($backups->isStale())->toBeTrue()
        ->and($backups->latest())->toBeNull();

    Storage::disk('backups')->put('backup-2026-11-22_100000-abc123.sql.gz', 'isi backup');

    expect($backups->isStale())->toBeFalse()
        ->and($backups->latest()['name'])->toBe('backup-2026-11-22_100000-abc123.sql.gz');
});

it('hanya admin yang bisa mengelola dan mengunduh backup', function () {
    $admin = User::factory()->role(Role::Admin)->create();
    $kasir = User::factory()->role(Role::Kasir)->create();
    $filename = 'backup-2026-11-22_100000-abc123.sql.gz';

    Storage::disk('backups')->put($filename, gzencode('-- backup uji'));

    $this->actingAs($kasir)->get(route('admin.backups.index'))->assertForbidden();
    $this->actingAs($kasir)->post(route('admin.backups.store'))->assertForbidden();
    $this->actingAs($kasir)->get(route('admin.backups.download', $filename))->assertForbidden();

    $this->actingAs($admin)->get(route('admin.backups.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.backups.download', $filename))
        ->assertOk()
        ->assertHeader('content-type', 'application/gzip');

    $this->actingAs($admin)->get(route('admin.backups.download', 'backup-invalid.sql.gz'))->assertNotFound();

    $this->actingAs($admin)->post(route('admin.backups.store'))
        ->assertRedirect(route('admin.backups.index'))
        ->assertSessionHas('status');

    expect(collect(Storage::disk('backups')->files())
        ->contains(fn (string $path): bool => str_contains($path, now()->format('Y-m-d_His'))))->toBeTrue();
});

it('menampilkan status sistem untuk admin', function () {
    $admin = User::factory()->role(Role::Admin)->create();
    $kasir = User::factory()->role(Role::Kasir)->create();

    $this->actingAs($kasir)->get(route('admin.system.index'))->assertForbidden();

    $this->actingAs($admin)->get(route('admin.system.index'))
        ->assertOk()
        ->assertSee('Status Sistem')
        ->assertSee(PHP_VERSION)
        ->assertSee('Belum ada backup.');
});
