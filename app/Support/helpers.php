<?php

use App\Services\SettingService;
use App\Support\Format;
use Carbon\CarbonInterface;

if (! function_exists('rupiah')) {
    function rupiah(int|float $amount): string
    {
        return Format::rupiah($amount);
    }
}

if (! function_exists('tanggal_id')) {
    function tanggal_id(DateTimeInterface|CarbonInterface|string|null $date): string
    {
        return Format::tanggal($date);
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('upload_url')) {
    function upload_url(?string $path): string
    {
        if (! $path) {
            return '';
        }

        if (file_exists(public_path('storage'))) {
            return asset('storage/'.$path);
        }

        return route('uploads.show', ['path' => ltrim($path, '/')]);
    }
}
