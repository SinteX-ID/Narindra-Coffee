<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Setting::saved(fn () => app(SettingService::class)->flush());
        Setting::deleted(fn () => app(SettingService::class)->flush());
    }
}
