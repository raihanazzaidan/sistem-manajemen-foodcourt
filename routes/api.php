<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Penjual\MenuController;
use App\Http\Controllers\Penjual\StanController;
use Illuminate\Support\Facades\Route;

// Route Auth Publik
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Route Katalog Publik (Bisa dilihat tanpa login)
Route::get('stan', [StanController::class, 'index']);
Route::get('stan/{stan}', [StanController::class, 'show']);
Route::get('menu', [MenuController::class, 'index']);
Route::get('menu/{menu}', [MenuController::class, 'show']);

// Route Wajib Login (Header: Authorization: Bearer <token>)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('user', UserController::class);
        Route::delete('stan/{stan}', [StanController::class, 'destroy']);
    });

    // Khusus Penjual & Admin
    Route::middleware('role:penjual,admin')->group(function () {
        Route::post('stan', [StanController::class, 'store']);
        Route::put('stan/{stan}', [StanController::class, 'update']);
        Route::apiResource('menu', MenuController::class)->except(['index', 'show']);
    });
});
