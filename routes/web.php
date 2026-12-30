<?php

use App\Http\Controllers\AskController;
use App\Http\Controllers\CoverController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RotaController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware('signed')->group(function () {
    Route::get('/asks/{ask}', [AskController::class, 'show'])->name('ask.show');
    Route::post('/asks/{ask}', [AskController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', [RotaController::class, 'show'])->name('rota');
    Route::get('/shifts/{shift}/candidates', [RotaController::class, 'candidates']);
    Route::post('/shifts', [ShiftController::class, 'store']);
    Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy']);
    Route::post('/shifts/{shift}/cover', [CoverController::class, 'store']);
    Route::post('/cover/{cover}/answer', [CoverController::class, 'answer']);
    Route::delete('/cover/{cover}', [CoverController::class, 'destroy']);
    Route::post('/logout', [LoginController::class, 'destroy']);
});
