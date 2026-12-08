<?php

use App\Http\Controllers\Admin\UserController;

use App\Http\Controllers\Penjual\StanController;
use App\Http\Controllers\Penjual\MenuController;

use Illuminate\Support\Facades\Route;

Route::apiResource('user', UserController::class);
Route::apiResource('menu', MenuController::class);

Route::apiResource('stan', StanController::class);
