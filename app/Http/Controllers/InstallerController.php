<?php

namespace App\Http\Controllers;

use App\Http\Requests\InstallerRequest;
use App\Services\InstallerService;
use Illuminate\View\View;

class InstallerController extends Controller
{
    public function show(InstallerService $installer): View
    {
        if ($installer->isInstalled()) {
            abort(404);
        }

        return view('installer.index', [
            'requirements' => $installer->requirements(),
            'connection' => (string) config('database.default'),
            'sampleMenu' => (bool) config('installer.sample_menu', true),
        ]);
    }

    public function store(InstallerRequest $request, InstallerService $installer): View
    {
        if ($installer->isInstalled()) {
            abort(404);
        }

        $data = $request->validated();

        $installer->install($data, $request->file('logo'));

        return view('installer.done', [
            'storeName' => (string) $data['store_name'],
            'username' => (string) $data['admin_username'],
        ]);
    }
}
