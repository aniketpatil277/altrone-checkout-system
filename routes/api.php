<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;

// Public Routes
Route::post('/auth/register', [AuthController::class , 'register']);
Route::post('/auth/login', [AuthController::class , 'login']);

// Protected Routes (Require Sanctum Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class , 'logout']);
    Route::get('/auth/me', [AuthController::class , 'me']);

    // Customer Cart & Checkout
    Route::get('/cart', [CartController::class , 'index']);
    Route::post('/cart', [CartController::class , 'add']);
    Route::delete('/cart/{productId}', [CartController::class , 'remove']);
    Route::post('/checkout', [CheckoutController::class , 'checkout']);

    // Customer Orders
    Route::get('/orders', [OrderController::class , 'index']);
    Route::get('/orders/{id}', [OrderController::class , 'show']);

    // Admin Routes
    Route::prefix('admin')->middleware(\App\Http\Middleware\EnsureUserHasRole::class . ':admin')->group(function () {
        Route::get('/orders', [AdminOrderController::class , 'index']);
        Route::get('/orders/{id}', [AdminOrderController::class , 'show']);
    });
});