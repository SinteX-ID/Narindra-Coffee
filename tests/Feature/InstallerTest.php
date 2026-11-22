<?php

use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->installerDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'narindra-installer-'.Str::lower(Str::random(10));
    File::ensureDirectoryExists($this->installerDir);

    config()->set([
        'installer.env_path' => $this->installerDir.DIRECTORY_SEPARATOR.'.env',
        'installer.marker_path' => $this->installerDir.DIRECTORY_SEPARATOR.'installed',
        'filesystems.disks.public.root' => $this->installerDir.DIRECTORY_SEPARATOR.'public',
    ]);
});

afterEach(function () {
    File::deleteDirectory($this->installerDir);
});

function installerPayload(string $database, bool $sample = true): array
{
    return [
        'connection' => 'sqlite',
        'database' => $database,
        'store_name' => 'Kedai Contoh',
        'store_address' => 'Jl. Mawar No. 1',
        'store_phone' => '081234567890',
        'admin_name' => 'Admin Uji',
        'admin_username' => 'adminuji',
        'admin_password' => 'Password123!',
        'admin_password_confirmation' => 'Password123!',
        'sample_menu' => $sample ? '1' : '0',
    ];
}

it('menjalankan wizard pemasangan lalu mengunci halaman install', function () {
    $database = $this->installerDir.DIRECTORY_SEPARATOR.'database.sqlite';

    config()->set([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $database,
    ]);
    DB::purge('sqlite');

    $this->get('/install')->assertOk();

    $response = $this->post('/install', array_merge(installerPayload($database), [
        'logo' => UploadedFile::fake()->image('logo.png', 64, 64),
    ]));

    $response->assertOk()->assertSee('Aplikasi siap dipakai');

    expect(File::exists(config('installer.marker_path')))->toBeTrue()
        ->and(File::exists(config('installer.env_path')))->toBeTrue();

    $env = (string) File::get(config('installer.env_path'));
    expect($env)->toContain('APP_NAME="Kedai Contoh"')
        ->toContain('APP_DEBUG=false')
        ->toContain('APP_KEY=base64:')
        ->toContain('DB_CONNECTION=sqlite')
        ->toContain('SESSION_SECURE_COOKIE=true');

    $admin = User::query()->where('username', 'adminuji')->firstOrFail();
    expect($admin->role)->toBe(Role::Admin)
        ->and($admin->is_active)->toBeTrue()
        ->and(Setting::query()->where('key', 'store_name')->value('value'))->toBe('Kedai Contoh')
        ->and(Setting::query()->where('key', 'logo_path')->value('value'))->not->toBeNull()
        ->and(Category::query()->count())->toBe(4)
        ->and(Product::query()->count())->toBe(9);

    $this->get('/install')->assertNotFound();
});

it('mengunci installer bila file penanda sudah ada', function () {
    File::put((string) config('installer.marker_path'), '{}');

    $this->get('/install')->assertNotFound();
    $this->post('/install', installerPayload(':memory:'))->assertNotFound();
});

it('mengunci installer bila database sudah berisi akun tanpa file penanda', function () {
    Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
    User::query()->create([
        'name' => 'Admin Awal',
        'username' => 'adminawal',
        'password' => 'Password123!',
        'role' => Role::Admin,
        'is_active' => true,
    ]);

    expect(File::exists(config('installer.marker_path')))->toBeFalse();

    $this->get('/install')->assertNotFound();
    $this->post('/install', installerPayload(':memory:'))->assertNotFound();
});

it('menolak isian wizard yang tidak valid', function () {
    $database = $this->installerDir.DIRECTORY_SEPARATOR.'database.sqlite';

    config()->set([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $database,
    ]);
    DB::purge('sqlite');

    $payload = installerPayload($database);
    unset($payload['store_name'], $payload['admin_password_confirmation']);
    $payload['admin_password'] = 'pendek';

    $this->post('/install', $payload)
        ->assertSessionHasErrors(['store_name', 'admin_password']);

    expect(File::exists(config('installer.marker_path')))->toBeFalse();
});

it('menyajikan fallback aman untuk gambar bila symlink storage tidak tersedia', function () {
    Storage::fake('public');
    Storage::disk('public')->put('logo-contoh.png', 'konten-gambar');

    $this->get(route('uploads.show', 'logo-contoh.png'))
        ->assertOk()
        ->assertHeader('content-type', 'image/png');

    $this->get('/uploads/../.env')->assertNotFound();
    $this->get(route('uploads.show', 'logo-contoh.txt'))->assertNotFound();
});
