<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();

        return view('dashboard', [
            'role' => $user->role,
            'roleLabel' => $user->role->label(),
        ]);
    }
}
