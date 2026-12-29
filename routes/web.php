<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\TakjilDonationController;
use App\Http\Controllers\ZakatTransactionController;
use Illuminate\Support\Facades\Route;

// --- Area Publik (tanpa login) ---
Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/papan-zakat/data', [PublicPortalController::class, 'boardData'])
    ->middleware('throttle:30,1')
    ->name('public.board.data');

Route::get('/ajukan-zakat', [PublicPortalController::class, 'createZakat'])->name('public.zakat.create');
Route::post('/ajukan-zakat', [PublicPortalController::class, 'storeZakat'])
    ->middleware('throttle:10,1')
    ->name('public.zakat.store');

Route::get('/jadwal-takjil', [PublicPortalController::class, 'takjilCalendar'])->name('public.takjil.index');
Route::post('/jadwal-takjil', [PublicPortalController::class, 'storeTakjil'])
    ->middleware('throttle:10,1')
    ->name('public.takjil.store');

Route::get('/kuitansi/{zakatTransaction}', [PublicPortalController::class, 'receipt'])
    ->middleware('signed')
    ->name('receipts.show');

// --- Area Internal Pengurus (wajib login & is_active = true) ---
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Zakat & Donasi
    Route::prefix('zakat')->name('zakat.')->group(function () {
        Route::get('/', [ZakatTransactionController::class, 'index'])->name('index');
        Route::post('/', [ZakatTransactionController::class, 'store'])->name('store');
        Route::get('/{zakatTransaction}', [ZakatTransactionController::class, 'show'])->name('show');
        Route::put('/{zakatTransaction}', [ZakatTransactionController::class, 'update'])->name('update');
        Route::post('/{zakatTransaction}/verify', [ZakatTransactionController::class, 'verify'])->name('verify');
        Route::post('/{zakatTransaction}/reject', [ZakatTransactionController::class, 'reject'])->name('reject');
        Route::delete('/{zakatTransaction}', [ZakatTransactionController::class, 'destroy'])->name('destroy');
        Route::post('/{zakatTransaction}/restore', [ZakatTransactionController::class, 'restore'])
            ->withTrashed()
            ->name('restore');
    });

    // Kelola Takjil
    Route::prefix('takjil')->name('takjil.')->group(function () {
        Route::get('/', [TakjilDonationController::class, 'index'])->name('index');
        Route::post('/', [TakjilDonationController::class, 'store'])->name('store');
        Route::put('/{takjilDonation}', [TakjilDonationController::class, 'update'])->name('update');
        Route::post('/{takjilDonation}/verify', [TakjilDonationController::class, 'verify'])->name('verify');
        Route::post('/{takjilDonation}/reject', [TakjilDonationController::class, 'reject'])->name('reject');
        Route::delete('/{takjilDonation}', [TakjilDonationController::class, 'destroy'])->name('destroy');
        Route::post('/{takjilDonation}/restore', [TakjilDonationController::class, 'restore'])
            ->withTrashed()
            ->name('restore');
    });
});

require __DIR__.'/settings.php';