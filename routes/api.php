<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\StatisticController;
use App\Http\Controllers\Api\AuthController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('check.token')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('users', UserController::class);

    Route::apiResource('products', ProductController::class);

    Route::apiResource('orders', OrderController::class);

    Route::post('/orders/{id}/details', [OrderController::class, 'storeDetail']);

    Route::put('/orders/{orderId}/details/{detailId}', [OrderController::class, 'updateDetail']);

    Route::get('/statistics/monthly', [StatisticController::class, 'monthly']);

    Route::get('/statistics/yearly', [StatisticController::class, 'yearly']);

});