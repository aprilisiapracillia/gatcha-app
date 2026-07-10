<?php

use App\Http\Controllers\Api\Admin\EventController;
use App\Http\Controllers\Api\Admin\HistoryController as AdminHistoryController;
use App\Http\Controllers\Api\Admin\ItemController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GachaController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

// ---- Public ----
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ---- Authenticated (any logged-in user) ----
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/user/profile', [ProfileController::class, 'show']);
    Route::get('/user/history', [ProfileController::class, 'history']);

    Route::get('/gacha', [GachaController::class, 'index']);
    Route::get('/gacha/{event}', [GachaController::class, 'show']);
    Route::post('/gacha/{event}/pull', [GachaController::class, 'pull']);

    // ---- Admin only ----
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::apiResource('events', EventController::class);
        Route::patch('events/{event}/toggle-active', [EventController::class, 'toggleActive']);

        Route::get('events/{event}/items', [ItemController::class, 'index']);
        Route::post('events/{event}/items', [ItemController::class, 'store']);
        Route::put('events/{event}/items/{item}', [ItemController::class, 'update']);
        Route::delete('events/{event}/items/{item}', [ItemController::class, 'destroy']);

        Route::get('history', [AdminHistoryController::class, 'index']);
    });
});
