<?php

use Illuminate\Support\Facades\Route;
use Modules\Children\Http\Controllers\ChildrenController;


Route::middleware(['auth:sanctum','role:Parent'])->prefix('children')->group(function () {
    Route::get('/my-children', [ChildrenController::class, 'myChildren']);
    Route::post('/attach', [ChildrenController::class, 'attach']);
    Route::delete('/detach/{child_id}', [ChildrenController::class, 'detach']);
    Route::get('/{child_id}', [ChildrenController::class, 'show']);
});
