<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AppSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\QurbanAnimalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoutineScheduleController;
use App\Http\Controllers\StaffUserController;
use App\Http\Controllers\TakjilDonationController;
use App\Http\Controllers\ZakatTransactionController;
use Illuminate\Support\Facades\Route;

// --- Area Publik (tanpa login) ---
Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/papan-zakat/data', [PublicPortalController::class, 'boardData'])
    ->middleware('throttle:30,1')
    ->name('public.board.data');
Route::get('/papan-qurban/data', [PublicPortalController::class, 'qurbanBoardData'])
    ->middleware('throttle:30,1')
    ->name('public.qurban.data');
Route::get('/info-qurban', [PublicPortalController::class, 'qurbanInfo'])->name('public.qurban.index');
Route::get('/ajukan-qurban', [PublicPortalController::class, 'createQurban'])->name('public.qurban.create');
Route::post('/ajukan-qurban', [PublicPortalController::class, 'storeQurban'])
    ->middleware('throttle:10,1')
    ->name('public.qurban.store');
Route::get('/cek-qurban', [PublicPortalController::class, 'lookupQurbanForm'])
    ->middleware('throttle:30,1')
    ->name('public.qurban.lookup');
Route::post('/cek-qurban', [PublicPortalController::class, 'lookupQurban'])
    ->middleware('throttle:6,1')
    ->name('public.qurban.lookup.search');

Route::get('/tentang', [PublicPortalController::class, 'about'])->name('public.about');
Route::get('/agenda-rutin', [PublicPortalController::class, 'routineSchedules'])->name('public.schedules.index');
Route::get('/kegiatan', [PublicPortalController::class, 'events'])->name('public.events.index');
Route::get('/kegiatan/{event:slug}', [PublicPortalController::class, 'eventShow'])->name('public.events.show');

Route::get('/ajukan-zakat', [PublicPortalController::class, 'createZakat'])->name('public.zakat.create');
Route::post('/ajukan-zakat', [PublicPortalController::class, 'storeZakat'])
    ->middleware('throttle:10,1')
    ->name('public.zakat.store');

Route::get('/cek-zakat', [PublicPortalController::class, 'lookupZakatForm'])
    ->middleware('throttle:30,1')
    ->name('public.zakat.lookup');
Route::post('/cek-zakat', [PublicPortalController::class, 'lookupZakat'])
    ->middleware('throttle:6,1')
    ->name('public.zakat.lookup.search');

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
        Route::get('/{zakatTransaction}/bukti-pembayaran', [ZakatTransactionController::class, 'paymentProof'])
            ->withTrashed()
            ->name('payment-proof');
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

    // Modul Qurban (bawaan khusus System Admin; dapat dibuka ke Operator/Pengawas via qurban_access)
    Route::prefix('qurban')->name('qurban.')->group(function () {
        Route::get('/', [QurbanAnimalController::class, 'index'])->name('index');
        Route::post('/', [QurbanAnimalController::class, 'store'])->name('store');

        // Antrean pengajuan Qurban (diletakkan sebelum /{qurbanAnimal} agar tidak tertangkap route model binding)
        Route::get('/pengajuan', [QurbanAnimalController::class, 'submissions'])->name('submissions.index');
        Route::post('/pengajuan', [QurbanAnimalController::class, 'storeSubmission'])->name('submissions.store');
        Route::get('/pengajuan/{qurbanSubmission}/bukti-pembayaran', [QurbanAnimalController::class, 'submissionPaymentProof'])
            ->withTrashed()
            ->name('submissions.payment-proof');
        Route::post('/pengajuan/{qurbanSubmission}/verify', [QurbanAnimalController::class, 'verifySubmission'])->name('submissions.verify');
        Route::post('/pengajuan/{qurbanSubmission}/reject', [QurbanAnimalController::class, 'rejectSubmission'])->name('submissions.reject');
        Route::delete('/pengajuan/{qurbanSubmission}', [QurbanAnimalController::class, 'destroySubmission'])->name('submissions.destroy');

        Route::get('/{qurbanAnimal}', [QurbanAnimalController::class, 'show'])->name('show');
        Route::put('/{qurbanAnimal}', [QurbanAnimalController::class, 'update'])->name('update');
        Route::delete('/{qurbanAnimal}', [QurbanAnimalController::class, 'destroy'])->name('destroy');
        Route::post('/{qurbanAnimal}/restore', [QurbanAnimalController::class, 'restore'])
            ->withTrashed()
            ->name('restore');

        Route::post('/{qurbanAnimal}/peserta', [QurbanAnimalController::class, 'storeParticipant'])->name('participants.store');
        Route::put('/{qurbanAnimal}/peserta/{qurbanParticipant}', [QurbanAnimalController::class, 'updateParticipant'])->name('participants.update');
        Route::post('/{qurbanAnimal}/peserta/{qurbanParticipant}/pindah', [QurbanAnimalController::class, 'moveParticipant'])->name('participants.move');
        Route::delete('/{qurbanAnimal}/peserta/{qurbanParticipant}', [QurbanAnimalController::class, 'destroyParticipant'])->name('participants.destroy');
    });

    // Administrasi Surat
    Route::prefix('surat')->name('letters.')->group(function () {
        Route::get('/', [LetterController::class, 'index'])->name('index');
        Route::get('/preview-number', [LetterController::class, 'previewNumber'])->name('preview');
        Route::post('/', [LetterController::class, 'store'])->name('store');
        Route::get('/{letter}', [LetterController::class, 'show'])->name('show');
        Route::put('/{letter}', [LetterController::class, 'update'])->name('update');
        Route::get('/{letter}/download', [LetterController::class, 'download'])->name('download');
        Route::delete('/{letter}', [LetterController::class, 'destroy'])->name('destroy');
    });

    // Jadwal Rutin Masjid
    Route::prefix('jadwal-rutin')->name('schedules.')->group(function () {
        Route::get('/', [RoutineScheduleController::class, 'index'])->name('index');
        Route::post('/', [RoutineScheduleController::class, 'store'])->name('store');
        Route::put('/{routineSchedule}', [RoutineScheduleController::class, 'update'])->name('update');
        Route::delete('/{routineSchedule}', [RoutineScheduleController::class, 'destroy'])->name('destroy');
        Route::post('/{routineSchedule}/restore', [RoutineScheduleController::class, 'restore'])
            ->withTrashed()
            ->name('restore');
    });

    // Event & Sesi
    Route::prefix('event')->name('events.')->group(function () {
        Route::get('/', [EventController::class, 'index'])->name('index');
        Route::post('/', [EventController::class, 'store'])->name('store');
        Route::get('/{event}', [EventController::class, 'show'])->name('show');
        Route::put('/{event}', [EventController::class, 'update'])->name('update');
        Route::delete('/{event}', [EventController::class, 'destroy'])->name('destroy');
        Route::post('/{event}/restore', [EventController::class, 'restore'])
            ->withTrashed()
            ->name('restore');
    });

    // Laporan & Export Buku Besar (read-only termasuk Pengawas; arsip diatur via archive_access)
    Route::prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export-csv', [ReportController::class, 'exportCsv'])->name('export.csv');
        Route::get('/export-qurban-csv', [ReportController::class, 'exportQurbanCsv'])->name('export.qurban.csv');
        Route::get('/cetak', [ReportController::class, 'printView'])->name('print');
    });

    // Lihat Periode (semua role aktif bisa lihat; aksi ubah khusus System Admin)
    Route::get('/periode', [PeriodController::class, 'index'])->name('periods.index');

    // Khusus System Admin
    Route::middleware('role:system_admin')->group(function () {
        Route::post('/periode', [PeriodController::class, 'store'])->name('periods.store');
        Route::put('/periode/{period}', [PeriodController::class, 'update'])->name('periods.update');
        Route::post('/periode/{period}/activate', [PeriodController::class, 'activate'])->name('periods.activate');
        Route::post('/periode/{period}/deactivate', [PeriodController::class, 'deactivate'])->name('periods.deactivate');
        Route::delete('/periode/{period}', [PeriodController::class, 'destroy'])->name('periods.destroy');

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('/pengaturan', [AppSettingController::class, 'index'])->name('settings.index');
            Route::put('/pengaturan/{appSetting}', [AppSettingController::class, 'update'])->name('settings.update');
            Route::post('/pengaturan/{appSetting}/logo', [AppSettingController::class, 'uploadLogo'])->name('settings.logo.upload');
            Route::delete('/pengaturan/{appSetting}/logo/{slot}', [AppSettingController::class, 'deleteLogo'])
                ->whereIn('slot', ['remas', 'mosque'])
                ->name('settings.logo.delete');
            Route::post('/pengaturan/{appSetting}/qris', [AppSettingController::class, 'uploadQris'])->name('settings.qris.upload');
            Route::delete('/pengaturan/{appSetting}/qris', [AppSettingController::class, 'deleteQris'])->name('settings.qris.delete');
            Route::post('/pengaturan/{appSetting}/pengurus/{index}/foto', [AppSettingController::class, 'uploadOfficerPhoto'])
                ->whereNumber('index')
                ->name('settings.officer-photo.upload');
            Route::delete('/pengaturan/{appSetting}/pengurus/{index}/foto', [AppSettingController::class, 'deleteOfficerPhoto'])
                ->whereNumber('index')
                ->name('settings.officer-photo.delete');

            Route::get('/pengguna', [StaffUserController::class, 'index'])->name('users.index');
            Route::post('/pengguna', [StaffUserController::class, 'store'])->name('users.store');
            Route::put('/pengguna/{user}', [StaffUserController::class, 'update'])->name('users.update');
            Route::post('/pengguna/{user}/toggle-active', [StaffUserController::class, 'toggleActive'])->name('users.toggle-active');

            Route::get('/log-audit', [ActivityLogController::class, 'index'])->name('logs.index');
        });
    });
});

require __DIR__.'/settings.php';