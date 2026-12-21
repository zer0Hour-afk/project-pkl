<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\SubKegiatanController;
use App\Http\Controllers\TriwulanController;
use App\Http\Controllers\TujuanController;
use Illuminate\Support\Facades\Route;


Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifikasi', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/baca', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/tujuan', [TujuanController::class, 'index'])->name('tujuan.index');
    Route::get('/program', [ProgramController::class, 'index'])->name('program.index');
    Route::get('/kegiatan', [KegiatanController::class, 'index'])->name('kegiatan.index');
    Route::get('/sub-kegiatan', [SubKegiatanController::class, 'index'])->name('sub-kegiatan.index');

    Route::get('/triwulan', [TriwulanController::class, 'index'])->name('triwulan.index');

    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/program', [LaporanController::class, 'program'])->name('program');
        Route::get('/triwulan', [LaporanController::class, 'triwulan'])->name('triwulan');
        Route::get('/tahunan', [LaporanController::class, 'tahunan'])->name('tahunan');
        Route::get('/strategis', [LaporanController::class, 'strategis'])->name('strategis');
        Route::get('/esakip', [LaporanController::class, 'esakip'])->name('esakip');
        Route::get('/belum-mencapai-target', [LaporanController::class, 'belumMencapaiTarget'])->name('belum-mencapai-target');
        Route::get('/{report}/ekspor', [LaporanController::class, 'export'])
            ->whereIn('report', ['program', 'triwulan', 'tahunan', 'strategis', 'esakip', 'belum-mencapai-target'])
            ->name('export');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('role:admin')->group(function () {
        Route::resource('pengguna', \App\Http\Controllers\UserManagementController::class)
            ->parameters(['pengguna' => 'user'])
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('users');

        Route::get('/audit-log', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit.index');
        Route::post('/backup/database', [\App\Http\Controllers\DatabaseBackupController::class, 'download'])->name('backup.download');
        Route::post('/triwulan/{tahun}/{triwulan}/kunci', [TriwulanController::class, 'lock'])
            ->where(['tahun' => '20[0-9]{2}|2100', 'triwulan' => '[1-4]'])
            ->name('triwulan.lock');
        Route::delete('/triwulan/{tahun}/{triwulan}/kunci', [TriwulanController::class, 'unlock'])
            ->where(['tahun' => '20[0-9]{2}|2100', 'triwulan' => '[1-4]'])
            ->name('triwulan.unlock');

        Route::get('/impor', [\App\Http\Controllers\CsvImportController::class, 'index'])->name('import.index');
        Route::get('/impor/template/{type}', [\App\Http\Controllers\CsvImportController::class, 'template'])
            ->whereIn('type', ['tujuan', 'program', 'kegiatan', 'sub_kegiatan', 'triwulan'])
            ->name('import.template');
        Route::post('/impor/pratinjau', [\App\Http\Controllers\CsvImportController::class, 'preview'])->name('import.preview');
        Route::post('/impor/terapkan', [\App\Http\Controllers\CsvImportController::class, 'apply'])->name('import.apply');
        Route::delete('/impor/pratinjau', [\App\Http\Controllers\CsvImportController::class, 'discard'])->name('import.discard');
    });

    Route::middleware('role:admin,operator')->group(function () {
        Route::resource('tujuan', TujuanController::class)->except(['index', 'show']);
        Route::resource('program', ProgramController::class)->except(['index', 'show']);
        Route::resource('kegiatan', KegiatanController::class)->except(['index', 'show']);
        Route::resource('sub-kegiatan', SubKegiatanController::class)->except(['index', 'show']);
        Route::get('/triwulan/{subKegiatan}/edit', [TriwulanController::class, 'edit'])->name('triwulan.edit');
        Route::put('/triwulan/{subKegiatan}', [TriwulanController::class, 'update'])->name('triwulan.update');
    });
});

require __DIR__.'/auth.php';
