
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\KaryawanController;
use App\Http\Controllers\Admin\CutiController;

// Halaman utama diarahkan ke login
Route::get('/', function () {
    return redirect()->route('login');
});

// Login untuk pengguna yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');
});

// Proses logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Dashboard dan fitur setelah login
Route::middleware('auth')->group(function () {

    // Dashboard Admin
    Route::get('/admin/dashboard', [
        DashboardController::class,
        'admin',
    ])->name('admin.dashboard');

    // Dashboard Karyawan
    Route::get('/karyawan/dashboard', [
        DashboardController::class,
        'karyawan',
    ])->name('karyawan.dashboard');

    // Semua route Admin
    Route::prefix('admin')
        ->name('admin.')
        ->group(function () {

            // CRUD Data Karyawan
            Route::get('/karyawan', [KaryawanController::class, 'index'])
                ->name('karyawan.index');

            Route::get('/karyawan/create', [KaryawanController::class, 'create'])
                ->name('karyawan.create');

            Route::post('/karyawan', [KaryawanController::class, 'store'])
                ->name('karyawan.store');

            Route::get('/karyawan/{karyawan}/edit', [KaryawanController::class, 'edit'])
                ->name('karyawan.edit');

            Route::put('/karyawan/{karyawan}', [KaryawanController::class, 'update'])
                ->name('karyawan.update');

            Route::delete('/karyawan/{karyawan}', [KaryawanController::class, 'destroy'])
                ->name('karyawan.destroy');

            // Pengelolaan Pengajuan Cuti
            Route::get('/cuti', [CutiController::class, 'index'])
                ->name('cuti.index');

            Route::put('/cuti/{cuti}/status', [CutiController::class, 'updateStatus'])
                ->name('cuti.updateStatus');
        });
});
