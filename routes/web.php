<?php

use App\Http\Controllers\Admin\BackupController as AdminBackupController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\SystemController as AdminSystemController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Barista\BaristaController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\Kasir\ClosingController as KasirClosingController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Kasir\MenuController as KasirMenuController;
use App\Http\Controllers\Kasir\OrderController as KasirOrderController;
use App\Http\Controllers\Kasir\PaymentController as KasirPaymentController;
use App\Http\Controllers\Kasir\RiwayatController as KasirRiwayatController;
use App\Http\Controllers\Kasir\ShiftController as KasirShiftController;
use App\Http\Controllers\Kasir\StrukController as KasirStrukController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\Owner\ReportController as OwnerReportController;
use App\Http\Controllers\UploadController;
use App\Http\Middleware\EnsureInstallerAvailable;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'show'])
    ->middleware(EnsureInstallerAvailable::class)
    ->name('install.show');

Route::post('/install', [InstallerController::class, 'store'])
    ->middleware(EnsureInstallerAvailable::class)
    ->name('install.store');

Route::get('/', function () {
    return redirect(auth()->check() ? auth()->user()->role->home() : route('login'));
})->name('home');

Route::get('/manifest.webmanifest', ManifestController::class)->name('pwa.manifest');

Route::get('/uploads/{path}', [UploadController::class, 'show'])
    ->where('path', '.*')
    ->name('uploads.show');

Route::get('/login', [LoginController::class, 'showLoginForm'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [LoginController::class, 'store'])
    ->middleware('guest')
    ->name('login.store');

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::middleware('role:kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/', [KasirDashboardController::class, 'index'])->name('index');
        Route::post('/shift', [KasirShiftController::class, 'store'])->name('shift.store');
        Route::get('/menu', [KasirMenuController::class, 'index'])->name('menu');
        Route::post('/orders', [KasirOrderController::class, 'store'])->name('orders.store');
        Route::patch('/orders/{order}/cancel', [KasirOrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('/pembayaran/{order}', [KasirPaymentController::class, 'show'])->name('payment.show');
        Route::post('/pembayaran/{order}', [KasirPaymentController::class, 'store'])->name('payment.store');
        Route::get('/struk/{order}', [KasirStrukController::class, 'show'])->name('struk.show');
        Route::get('/closing', [KasirClosingController::class, 'index'])->name('closing.index');
        Route::post('/closing/{shift}', [KasirClosingController::class, 'store'])->name('closing.store');
        Route::get('/closing/{shift}', [KasirClosingController::class, 'summary'])->name('closing.summary');
    });

    Route::middleware('role:kasir,owner,admin')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/riwayat', [KasirRiwayatController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/{order}', [KasirRiwayatController::class, 'show'])->name('riwayat.show');
        Route::get('/riwayat/{order}/struk', [KasirStrukController::class, 'reprint'])->name('riwayat.reprint');
        Route::post('/riwayat/{order}/cancel', [KasirRiwayatController::class, 'cancel'])
            ->middleware('role:owner,admin')
            ->name('riwayat.cancel');
    });

    Route::get('/audit', [AuditLogController::class, 'index'])
        ->middleware('role:owner,admin')
        ->name('audit.index');

    Route::middleware('role:barista,owner,admin')->prefix('barista')->name('barista.')->group(function () {
        Route::get('/', [BaristaController::class, 'index'])->name('index');
        Route::get('/orders', [BaristaController::class, 'orders'])->name('orders');

        Route::post('/orders/{order}/start', [BaristaController::class, 'start'])
            ->middleware('role:barista')
            ->name('orders.start');

        Route::post('/orders/{order}/finish', [BaristaController::class, 'finish'])
            ->middleware('role:barista')
            ->name('orders.finish');
    });

    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('/', [OwnerReportController::class, 'index'])->name('index');
        Route::get('/ekspor', [OwnerReportController::class, 'export'])->name('rekap.export');
        Route::get('/orders/{order}', [OwnerReportController::class, 'order'])->name('orders.show');
    });

    Route::get('/admin', [AdminDashboardController::class, 'index'])
        ->middleware('role:admin')
        ->name('admin.index');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {
            Route::resource('categories', AdminCategoryController::class)->except(['show', 'destroy']);
            Route::resource('products', AdminProductController::class)->except('show');
            Route::patch('products/{product}/sold-out', [AdminProductController::class, 'toggleSoldOut'])
                ->name('products.sold-out');
            Route::resource('users', AdminUserController::class)->except('show');
            Route::patch('users/{user}/password', [AdminUserController::class, 'resetPassword'])
                ->name('users.password');
            Route::get('settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [AdminSettingController::class, 'update'])->name('settings.update');

            Route::get('backups', [AdminBackupController::class, 'index'])->name('backups.index');
            Route::post('backups', [AdminBackupController::class, 'store'])->name('backups.store');
            Route::get('backups/{backup}/download', [AdminBackupController::class, 'download'])
                ->where('backup', 'backup-[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{6}-[a-z0-9]+\.sql\.gz')
                ->name('backups.download');

            Route::get('system', [AdminSystemController::class, 'index'])->name('system.index');
        });

    Route::get('/komponen', [DemoController::class, 'index'])
        ->name('components.demo');
});
