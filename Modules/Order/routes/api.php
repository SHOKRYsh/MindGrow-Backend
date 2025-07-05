<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\OrderController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/orders', [OrderController::class, 'myOrders']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware('ExceptRole:Seller');
    Route::delete('/orders/{id}', [OrderController::class, 'destroy']);
    Route::post('/orders/update/{id}', [OrderController::class, 'update']);
    Route::get('/orders/{order_id}', [OrderController::class, 'show']);
    Route::post('/orders/reviews', [OrderController::class, 'addReview'])->middleware('ExceptRole:Seller');

    Route::post('orders/{order_id}/change-status', [OrderController::class, 'changeStatus'])->middleware('role:Seller');
});