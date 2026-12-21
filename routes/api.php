<?php

use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

/*
| Tất cả route có tiền tố /api. Xem README.md để biết tham số từng API.
*/

// Upload: chấp nhận API key (web chính) hoặc token upload đã ký (trình duyệt)
Route::middleware('cdn.auth:upload')->prefix('files')->group(function () {
    Route::post('upload', [UploadController::class, 'upload']);
    Route::post('upload-many', [UploadController::class, 'uploadMany']);
    Route::post('chunk', [UploadController::class, 'chunk']);
});

// Các thao tác còn lại: chỉ API key
Route::middleware('cdn.auth')->group(function () {
    Route::get('ping', [FileController::class, 'ping']);
    Route::post('tokens', [FileController::class, 'token']);

    Route::prefix('files')->group(function () {
        Route::get('info', [FileController::class, 'info']);
        Route::post('exists', [FileController::class, 'exists']);
        Route::get('list', [FileController::class, 'list']);
        Route::get('download', [FileController::class, 'download']);
        Route::post('delete', [FileController::class, 'delete']);
        Route::post('mark-deleted', [FileController::class, 'markDeleted']);
        Route::post('delete-dir', [FileController::class, 'deleteDir']);
        Route::post('move', [FileController::class, 'move']);
        Route::post('copy', [FileController::class, 'copy']);
        Route::post('zip', [FileController::class, 'zip']);
    });
});
