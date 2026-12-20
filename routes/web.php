<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminBukuController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminLaporanAkunController;
use App\Http\Controllers\AdminNotifikasiController;
use App\Http\Controllers\AdminProfilController;
use App\Http\Controllers\AdminValidasiBukuController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Middleware\CekAdmin;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Halaman login admin (boleh dibuka tanpa login)
Route::get('/admin/login', fn () => view('admin.login'))
    ->name('admin.login');

// Proses login admin
Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->name('admin.login.post');

// =============================================
// Semua halaman admin: WAJIB LOGIN
// (nama & foto admin otomatis tampil di topbar)
// =============================================
Route::middleware(CekAdmin::class)->prefix('admin')->group(function () {

    Route::get('/dashboard', [AdminDashboardController::class, 'index'])
        ->name('admin.dashboard');

    Route::get('/validasi-buku', [AdminValidasiBukuController::class, 'index'])
        ->name('admin.validasi-buku');

    Route::post('/buku', [AdminBukuController::class, 'store'])
        ->name('admin.buku.store');

    Route::post('/validasi-buku', [AdminValidasiBukuController::class, 'store'])
        ->name('admin.validasi-buku.store');

    Route::get('/validasi-buku/{id}/edit', [AdminValidasiBukuController::class, 'edit'])
        ->name('admin.buku.edit');

    Route::post('/validasi-buku/{id}/update', [AdminValidasiBukuController::class, 'update'])
        ->name('admin.buku.update');

    Route::post('/validasi-buku/{id}/delete', [AdminValidasiBukuController::class, 'destroy'])
        ->name('admin.buku.delete');
    
    Route::post('/validasi-buku/{id}/approve', [AdminValidasiBukuController::class, 'approve'])
        ->name('admin.buku.approve');

    Route::post('/validasi-buku/{id}/reject', [AdminValidasiBukuController::class, 'reject'])
        ->name('admin.buku.reject');

    Route::get('/laporan-akun', [AdminLaporanAkunController::class, 'index'])
        ->name('admin.laporan-akun');

    Route::post('/laporan-akun/{id}/ignore', [AdminLaporanAkunController::class, 'ignore'])
        ->name('admin.laporan.ignore');

    Route::post('/laporan-akun/{id}/warning', [AdminLaporanAkunController::class, 'warning'])
        ->name('admin.laporan.warning');

    Route::post('/laporan-akun/{id}/ban', [AdminLaporanAkunController::class, 'ban'])
        ->name('admin.laporan.ban');

    Route::post('/laporan-akun/{id}/unban', [AdminLaporanAkunController::class, 'unban'])
        ->name('admin.laporan.unban');

    Route::post('/laporan-akun/{id}/hide-post', [AdminLaporanAkunController::class, 'hidePost'])
        ->name('admin.laporan.hide-post');

    Route::post('/laporan-akun/{id}/delete-post', [AdminLaporanAkunController::class, 'deletePost'])
        ->name('admin.laporan.delete-post');

    Route::get('/siaran-notifikasi', [AdminNotifikasiController::class, 'index'])
        ->name('admin.siaran-notifikasi');

    Route::post('/siaran-notifikasi', [AdminNotifikasiController::class, 'store'])
        ->name('admin.siaran-notifikasi.store');

    Route::post('/siaran-notifikasi/{id}/update', [AdminNotifikasiController::class, 'update'])
        ->name('admin.siaran-notifikasi.update');

    Route::post('/siaran-notifikasi/{id}/delete', [AdminNotifikasiController::class, 'destroy'])
        ->name('admin.siaran-notifikasi.delete');

    // Setting Akun
    Route::get('/profil', [AdminProfilController::class, 'show'])->name('admin.profil');
    Route::put('/profil', [AdminProfilController::class, 'update'])->name('admin.profil.update');

    // Logout
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

Route::middleware('guest')->group(function () {
    // Halaman isi email
    Route::get('/lupa-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
        ->name('password.request');

    // Kirim tautan reset (dibatasi 5x per menit)
    Route::post('/lupa-password', [ForgotPasswordController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    // Halaman isi kata sandi baru (nama route 'password.reset' wajib, dipakai Laravel di email)
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    // Simpan kata sandi baru
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])
        ->name('password.update');
<<<<<<< HEAD
});
=======
});

// Fallback akses file storage publik jika symlink public/storage belum tersedia di Windows
Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');

    if ($cleanPath === '' || ! Storage::disk('public')->exists($cleanPath)) {
        abort(404);
    }

    return Storage::disk('public')->response($cleanPath);
})->where('path', '.*');
>>>>>>> mergebranch
