<?php

use Illuminate\Support\Facades\Route;
use Modules\Children\Http\Controllers\ChildAuthController;
use Modules\Children\Http\Controllers\ChildrenController;
use Modules\Children\Http\Controllers\ParentRewardController;
use Modules\Children\Http\Controllers\RewardOrderController;

Route::middleware(['auth:sanctum','role:Parent'])->prefix('children')->group(function () {
    Route::get('/my-children', [ChildrenController::class, 'myChildren']);
    Route::get('/{child_id}', [ChildrenController::class, 'show'])->where('child_id', '[0-9]+');
    Route::post('/create', [ChildrenController::class, 'createChild']);
    Route::post('/{child_id}/update', [ChildrenController::class, 'updateChild']);

    Route::get('/assignments', [ChildrenController::class, 'getMyChildrenAssignments']);
    Route::get('/teachers', [ChildrenController::class, 'getMyChildrenTeachers']);
});

Route::post('/child-login', [ChildAuthController::class, 'login']);
Route::post('/child-update-profile', [ChildAuthController::class, 'updateProfile'])->middleware('auth:sanctum') ;
Route::get('/child-show-profile', [ChildAuthController::class, 'showProfile'])->middleware('auth:sanctum') ;

// Parent routes for managing rewards
Route::middleware(['auth:sanctum','role:Parent'])->prefix('parent-rewards')->group(function () {
    Route::get('/', [ParentRewardController::class, 'index']);
    Route::get('/{id}', [ParentRewardController::class, 'show'])->where('id', '[0-9]+');
    Route::post('/', [ParentRewardController::class, 'store']);
    Route::post('/update/{id}', [ParentRewardController::class, 'update']);
    Route::delete('/{id}', [ParentRewardController::class, 'destroy']);

    Route::get('/orders', [ParentRewardController::class, 'ListOrders']);
    Route::post('/orders/{id}/deliver', [ParentRewardController::class, 'deliverOrder']);
});

// Child routes for ordering rewards
Route::middleware(['auth:sanctum','role:Child'])->prefix('reward-orders')->group(function () {
    Route::get('/rewards', [RewardOrderController::class, 'ListRewards']);
    Route::get('/', [RewardOrderController::class, 'ListOrders']);
    Route::post('/', [RewardOrderController::class, 'store']);
});