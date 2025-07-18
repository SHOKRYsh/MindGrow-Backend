<?php

use Illuminate\Support\Facades\Route;
use Modules\Children\Http\Controllers\ChildAuthController;
use Modules\Children\Http\Controllers\ChildrenController;


Route::middleware(['auth:sanctum','role:Parent'])->prefix('children')->group(function () {
    Route::get('/my-children', [ChildrenController::class, 'myChildren']);
    Route::get('/{child_id}', [ChildrenController::class, 'show']);
    Route::post('/create', [ChildrenController::class, 'createChild']);
});

Route::post('/child-login', [ChildAuthController::class, 'login']);
Route::post('/child-update-profile', [ChildAuthController::class, 'updateProfile'])->middleware('auth:sanctum') ;
