<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ImageUploadService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    private const TEXT_KEYS = [
        'store_name',
        'store_address',
        'store_phone',
        'receipt_footer',
        'paper_width',
        'late_threshold_minutes',
        'poll_interval_seconds',
    ];

    public function __construct(
        private readonly SettingService $settings,
        private readonly ImageUploadService $images,
        private readonly AuditService $audit,
    ) {}

    public function edit(): View
    {
        $denominations = json_decode((string) setting('denominations', '[]'), true);

        return view('admin.settings.edit', [
            'settings' => [
                'store_name' => setting('store_name', ''),
                'store_address' => setting('store_address', ''),
                'store_phone' => setting('store_phone', ''),
                'logo_path' => setting('logo_path'),
                'receipt_footer' => setting('receipt_footer', ''),
                'paper_width' => setting('paper_width', '58'),
                'auto_print_receipt' => setting('auto_print_receipt', '0'),
                'denominations' => is_array($denominations) ? implode(', ', $denominations) : '',
                'late_threshold_minutes' => setting('late_threshold_minutes', 10),
                'poll_interval_seconds' => setting('poll_interval_seconds', 4),
            ],
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $old = [];

        foreach ([...self::TEXT_KEYS, 'denominations', 'logo_path', 'auto_print_receipt'] as $key) {
            $old[$key] = setting($key);
        }

        $values = [];

        foreach (self::TEXT_KEYS as $key) {
            $values[$key] = (string) $request->input($key, '');
        }

        $values['denominations'] = json_encode($request->denominations());
        $values['logo_path'] = $old['logo_path'];
        $values['auto_print_receipt'] = $request->boolean('auto_print_receipt') ? '1' : '0';

        if ($request->hasFile('logo')) {
            $values['logo_path'] = $this->images->store($request->file('logo'), 'settings');
        }

        $changes = [];

        foreach ($values as $key => $value) {
            if ((string) ($old[$key] ?? '') !== (string) $value) {
                $changes[$key] = [
                    'old' => $old[$key] ?? null,
                    'new' => $value,
                ];
            }
        }

        foreach ($values as $key => $value) {
            $this->settings->set($key, $value);
        }

        if ($changes !== []) {
            $this->audit->log(
                action: 'setting_updated',
                user: $this->actor(),
                entityType: 'setting',
                meta: ['changes' => $changes],
                ip: $request->ip(),
            );
        }

        return redirect()->route('admin.settings.edit')
            ->with('status', 'Pengaturan toko berhasil disimpan.');
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
