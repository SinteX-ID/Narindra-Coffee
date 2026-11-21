<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember("setting:{$key}", now()->addDay(), function () use ($key, $default) {
            return Setting::query()->where('key', $key)->value('value') ?? $default;
        });
    }

    public function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        $this->forget($key);
    }

    public function forget(string $key): void
    {
        Cache::forget("setting:{$key}");
    }

    public function flush(): void
    {
        // Cache store lokal tidak mendukung tag, jadi hapus satu per satu.
        foreach (Setting::query()->pluck('key') as $key) {
            $this->forget($key);
        }
    }
}
