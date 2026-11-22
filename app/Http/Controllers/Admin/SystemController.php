<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemStatusService;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function index(SystemStatusService $status): View
    {
        return view('admin.system', [
            'status' => $status->report(),
        ]);
    }
}
