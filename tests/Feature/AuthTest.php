<?php

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
});

it('menampilkan halaman login', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Masuk')
        ->assertSee('Username');
});

it('mengarahkan tamu ke login dan user ke dashboardnya', function () {
    $this->get('/kasir')->assertRedirect(route('login'));
    $this->get('/')->assertRedirect(route('login'));

    $user = User::factory()->role(Role::Kasir)->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(Role::Kasir->home());
});

it('mengarahkan setiap role ke dashboard masing-masing', function () {
    foreach (Role::cases() as $role) {
        $user = User::factory()->role($role)->create();

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect($role->home());

        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
});

it('menolak username atau password yang salah', function () {
    $response = $this->post('/login', [
        'username' => 'kasir1',
        'password' => 'salah-salah',
    ]);

    $response->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->toContain('Username atau password salah');

    $this->assertGuest();
    $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed']);
});

it('menolak akun yang tidak aktif', function () {
    $user = User::factory()->create([
        'is_active' => false,
        'role' => Role::Kasir,
    ]);

    $this->post('/login', [
        'username' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors('username');

    $this->assertGuest();
});

it('membatasi enam percobaan login gagal dalam satu menit', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'username' => 'kasir1',
            'password' => 'salah-salah',
        ])->assertSessionHasErrors('username');
    }

    $response = $this->post('/login', [
        'username' => 'kasir1',
        'password' => 'salah-salah',
    ]);

    $response->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->toContain('Terlalu banyak percobaan');
});

it('mengembalikan 403 saat mengakses dashboard role lain', function () {
    $kasir = User::factory()->role(Role::Kasir)->create();

    $this->actingAs($kasir)->get('/kasir')->assertOk();
    $this->actingAs($kasir)->get('/barista')->assertForbidden();
    $this->actingAs($kasir)->get('/owner')->assertForbidden();
    $this->actingAs($kasir)->get('/admin')->assertForbidden();
});

it('menampilkan halaman contoh komponen untuk user login', function () {
    $user = User::factory()->role(Role::Owner)->create();

    $this->actingAs($user)
        ->get('/komponen')
        ->assertOk()
        ->assertSee('Contoh komponen')
        ->assertSee('Buka konfirmasi');
});

it('memformat rupiah dan tanggal Indonesia', function () {
    expect(rupiah(15000))->toBe('Rp 15.000')
        ->and(tanggal_id('2026-10-14'))->toBe('Rabu, 14 Okt 2026');
});

it('membaca dan membersihkan cache settings', function () {
    $this->seed();

    expect(setting('paper_width'))->toBe('58');

    app(SettingService::class)->set('paper_width', '80');

    expect(setting('paper_width'))->toBe('80')
        ->and(Setting::query()->where('key', 'paper_width')->value('value'))->toBe('80');
});
