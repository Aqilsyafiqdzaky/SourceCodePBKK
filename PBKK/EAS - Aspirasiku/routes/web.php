<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ComplaintController as AdminComplaintController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/bukti/{evidence}', [EvidenceController::class, 'download'])->name('evidences.download');
    Route::get('/riwayat-bukti/{history}', [EvidenceController::class, 'historyEvidence'])->name('histories.evidence');

    Route::middleware('role:pelapor')->group(function (): void {
        Route::get('/pengaduan', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/pengaduan/buat', [ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('/pengaduan', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::get('/pengaduan/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/pengaduan', [AdminComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/pengaduan/{complaint}', [AdminComplaintController::class, 'show'])->name('complaints.show');
        Route::patch('/pengaduan/{complaint}/status', [AdminComplaintController::class, 'updateStatus'])->name('complaints.update-status');
        Route::post('/pengaduan/{complaint}/tanggapan', [AdminComplaintController::class, 'storeResponse'])->name('complaints.responses.store');
        Route::resource('/kategori', AdminCategoryController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])->parameters(['kategori' => 'category'])->names('categories');
    });
});
