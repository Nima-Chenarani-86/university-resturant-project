<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FoodController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| All routes here are prefixed with "api" by the RouteServiceProvider.
| Public routes: register, login, browse the food menu.
| Everything else requires a valid Sanctum bearer token.
|
*/

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// The menu is public; only mutations require authentication.
Route::apiResource('foods', FoodController::class)->only(['index', 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::get('user', [AuthController::class, 'me']); // kept for Laravel's default /api/user route
    Route::post('logout', [AuthController::class, 'logout']);

    Route::apiResource('foods', FoodController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('users', UserController::class);
    Route::apiResource('orders', OrderController::class);
});
