<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('mengarahkan pengunjung ke halaman login', function () {
    get('/')
        ->assertRedirect(route('login'));
});

it('memakai bahasa Indonesia dan zona waktu Asia/Jakarta', function () {
    expect(config('app.locale'))->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');

    get('/login')->assertOk()->assertSee('Asia/Jakarta');
});
