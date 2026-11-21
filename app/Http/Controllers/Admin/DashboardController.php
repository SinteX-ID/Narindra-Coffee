<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'categoryCount' => Category::query()->count(),
            'productCount' => Product::query()->count(),
            'userCount' => User::query()->count(),
            'catalogVersion' => (int) setting('catalog_version', 1),
        ]);
    }
}
