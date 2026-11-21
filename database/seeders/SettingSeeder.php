<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $settings = [
            'store_name' => 'Narindra Coffee',
            'store_address' => '',
            'store_phone' => '',
            'logo_path' => null,
            'receipt_footer' => 'Terima kasih telah berkunjung.',
            'paper_width' => '58',
            'auto_print_receipt' => '0',
            'denominations' => json_encode([100000, 50000, 20000, 10000, 5000, 2000, 1000]),
            'late_threshold_minutes' => '10',
            'poll_interval_seconds' => '4',
            'catalog_version' => '1',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
