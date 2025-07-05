<?php

use Illuminate\Support\Facades\Route;
use Modules\Store\Http\Controllers\CategoryController;
use Modules\Store\Http\Controllers\ProductController;
use Modules\Store\Http\Controllers\StoreController;

Route::prefix('store')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [StoreController::class, 'index']);
    Route::get('/{id}', [StoreController::class, 'show']);
    Route::post('/update', [StoreController::class, 'update'])->middleware('role:Seller');;
    Route::post('/activate/{id}', [StoreController::class, 'activate'])->middleware('role:SuperAdmin');
});


Route::prefix('category')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [CategoryController::class, 'index']);
    Route::post('/', [CategoryController::class, 'store'])->middleware('role:SuperAdmin');
    Route::get('/{id}', [CategoryController::class, 'show']);
    Route::post('/update/{id}', [CategoryController::class, 'update'])->middleware('role:SuperAdmin');
    Route::delete('/{id}', [CategoryController::class, 'destroy'])->middleware('role:SuperAdmin');
});


Route::prefix('product')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [ProductController::class, 'index']);
    Route::get('/{id}', [ProductController::class, 'show']);
    Route::post('/', [ProductController::class, 'store'])->middleware('role:Seller');
    Route::post('/update/{id}', [ProductController::class, 'update'])->middleware('role:Seller');
    Route::delete('/{id}', [ProductController::class, 'destroy'])->middleware('role:Seller');
});
