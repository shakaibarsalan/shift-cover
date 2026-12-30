<?php

use App\Http\Controllers\CoverController;
use App\Http\Controllers\OpenCoverController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/token', [TokenController::class, 'store'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::delete('/token', [TokenController::class, 'destroy']);
    Route::get('/shifts', [ShiftController::class, 'index']);
    Route::post('/shifts/{shift}/cover', [CoverController::class, 'store']);
    Route::get('/cover', OpenCoverController::class);
    Route::post('/cover/{cover}/answer', [CoverController::class, 'answer']);
    Route::delete('/cover/{cover}', [CoverController::class, 'destroy']);
});
