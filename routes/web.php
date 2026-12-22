<?php

use App\Http\Controllers\Admin\ApiDocController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FileBrowserController;
use App\Http\Controllers\Admin\FileListController;
use App\Http\Controllers\Admin\LogController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response('CDN OK', 200)->header('Content-Type', 'text/plain'));

// ===== Admin =====
Route::prefix('admin')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('admin.login');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('admin.logout');

        Route::get('/', DashboardController::class)->name('admin.dashboard');

        Route::get('files', [FileBrowserController::class, 'index'])->name('admin.files');
        Route::get('files/search', [FileBrowserController::class, 'search'])->name('admin.files.search');
        Route::get('files/download', [FileBrowserController::class, 'download'])->name('admin.files.download');

        Route::get('file-list', FileListController::class)->name('admin.file-list');

        Route::get('logs', [LogController::class, 'index'])->name('admin.logs');
        Route::get('logs/download', [LogController::class, 'download'])->name('admin.logs.download');
        Route::post('logs/delete', [LogController::class, 'destroy'])->name('admin.logs.delete');

        Route::get('api', ApiDocController::class)->name('admin.api');
    });
});
