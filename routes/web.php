<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\KbArticleController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\Network\IpAddressController;
use App\Http\Controllers\Network\NetworkDocumentController;
use App\Http\Controllers\Network\NetworkLinkController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\Settings\AuditLogController;
use App\Http\Controllers\Settings\DeviceCategoryController;
use App\Http\Controllers\Settings\KbCategoryController;
use App\Http\Controllers\Settings\LocationController;
use App\Http\Controllers\Settings\TrashController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

// Tiket karyawan — tanpa login (akses tetap dibatasi jaringan kantor/VPN lewat ALLOWED_IPS)
Route::prefix('lapor')->name('tickets.')->group(function () {
    Route::get('/', [TicketController::class, 'create'])->name('create');
    Route::post('/', [TicketController::class, 'store'])->middleware('throttle:tickets')->name('store');
    Route::get('/p/{token}', [TicketController::class, 'device'])->where('token', '[a-z0-9]{6,20}')->name('device');
    Route::post('/cek', [TicketController::class, 'lookup'])->middleware('throttle:ticket-lookup')->name('lookup');
    Route::get('/{code}', [TicketController::class, 'show'])->where('code', 'ISS-[0-9]{4}-[0-9]{4,}')->name('show');
    Route::post('/{code}/balas', [TicketController::class, 'reply'])->where('code', 'ISS-[0-9]{4}-[0-9]{4,}')->middleware('throttle:tickets')->name('reply');
});

Route::middleware(['auth', 'account'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/cari', SearchController::class)->name('search');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');

    // Inventaris
    Route::get('/inventaris/label-qr', [DeviceController::class, 'labels'])->name('devices.labels');
    Route::get('/inventaris/{device}/foto', [DeviceController::class, 'photo'])->withTrashed()->name('devices.photo');
    Route::post('/inventaris/{device}/riwayat', [DeviceController::class, 'storeHistory'])->name('devices.history.store');
    Route::delete('/inventaris/{device}/riwayat/{history}', [DeviceController::class, 'destroyHistory'])->name('devices.history.destroy');
    Route::resource('inventaris', DeviceController::class)->parameters(['inventaris' => 'device'])->names('devices')->withTrashed(['show']);

    // Permasalahan & solusi
    Route::post('/permasalahan/{issue}/update', [IssueController::class, 'storeUpdate'])->name('issues.updates.store');
    Route::resource('permasalahan', IssueController::class)->parameters(['permasalahan' => 'issue'])->names('issues')->withTrashed(['show']);

    // Dokumentasi jaringan
    Route::prefix('jaringan')->name('network.')->group(function () {
        Route::get('/', fn () => redirect()->route('network.ips.index'))->name('index');
        Route::resource('ip', IpAddressController::class)->parameters(['ip' => 'ip'])->names('ips')->except('show');
        Route::resource('koneksi', NetworkLinkController::class)->parameters(['koneksi' => 'link'])->names('links');
        Route::resource('dokumen', NetworkDocumentController::class)->parameters(['dokumen' => 'document'])->names('documents');
    });

    // Password vault (hanya Admin & Staff IT)
    Route::middleware('can:view-sensitive')->prefix('vault')->name('vault.')->group(function () {
        Route::post('/unlock', [VaultController::class, 'unlock'])->middleware('throttle:login')->name('unlock');
        Route::post('/lock', [VaultController::class, 'lock'])->name('lock');
        Route::post('/{entry}/reveal', [VaultController::class, 'reveal'])->middleware('throttle:vault')->name('reveal');
        Route::get('/log-akses', [VaultController::class, 'accessLog'])->middleware('can:admin')->name('access-log');
    });
    Route::resource('vault', VaultController::class)->parameters(['vault' => 'entry'])->middleware('can:view-sensitive')->except('show');

    // Maintenance
    Route::post('/maintenance/{maintenance}/selesai', [MaintenanceController::class, 'complete'])->name('maintenances.complete');
    Route::resource('maintenance', MaintenanceController::class)->parameters(['maintenance' => 'maintenance'])->names('maintenances');

    // Knowledge base
    Route::post('/kb/gambar', [KbArticleController::class, 'uploadImage'])->middleware('can:manage')->name('kb.images.store');
    Route::get('/kb/gambar/{filename}', [KbArticleController::class, 'image'])->where('filename', '[A-Za-z0-9\-]+\.[a-z0-9]+')->name('kb.images.show');
    Route::get('/kb/{article}/versi/{version}', [KbArticleController::class, 'version'])->name('kb.versions.show');
    Route::post('/kb/{article}/versi/{version}/pulihkan', [KbArticleController::class, 'restoreVersion'])->middleware('can:manage')->name('kb.versions.restore');
    Route::get('/kb/{article}/cetak', [KbArticleController::class, 'print'])->name('kb.print');
    Route::resource('kb', KbArticleController::class)->parameters(['kb' => 'article']);

    // Aktivitas & laporan
    Route::resource('aktivitas', ActivityController::class)->parameters(['aktivitas' => 'activity'])->names('activities')->except('show');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/laporan/excel', [ReportController::class, 'excel'])->name('reports.excel');

    // Lampiran
    Route::get('/lampiran/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('/lampiran/{attachment}', [AttachmentController::class, 'destroy'])->middleware('can:manage')->name('attachments.destroy');

    // Pengaturan
    Route::prefix('pengaturan')->name('settings.')->group(function () {
        Route::middleware('can:manage')->group(function () {
            Route::resource('lokasi', LocationController::class)->parameters(['lokasi' => 'location'])->names('locations')->except('show');
            Route::resource('kategori-perangkat', DeviceCategoryController::class)->parameters(['kategori-perangkat' => 'category'])->names('device-categories')->except('show');
            Route::resource('kategori-kb', KbCategoryController::class)->parameters(['kategori-kb' => 'category'])->names('kb-categories')->except('show');
        });
        Route::middleware('can:admin')->group(function () {
            Route::resource('pengguna', UserController::class)->parameters(['pengguna' => 'user'])->names('users')->except('show');
            Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
            Route::get('/audit-log/{log}', [AuditLogController::class, 'show'])->name('audit.show');
            Route::get('/sampah', [TrashController::class, 'index'])->name('trash.index');
            Route::post('/sampah/{type}/{id}/pulihkan', [TrashController::class, 'restore'])->name('trash.restore');
        });
    });
});
