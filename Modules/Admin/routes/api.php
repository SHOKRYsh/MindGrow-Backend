<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\GradeController;
use Modules\Admin\Http\Controllers\SchoolController;
use Modules\Admin\Http\Controllers\SubjectController;


Route::get('schools', [SchoolController::class, 'index']);
Route::get('schools/{id}', [SchoolController::class, 'show']);
Route::prefix('schools')->middleware(['auth:sanctum','role:SuperAdmin'])->group(function () {
    Route::post('/', [SchoolController::class, 'store']);
    Route::post('{id}/update', [SchoolController::class, 'update']);
    Route::delete('{id}', [SchoolController::class, 'destroy']);
});

// ------------------------------------------------------------------------------------------------------

Route::get('grades', [GradeController::class, 'index']);
Route::get('grades/{id}', [GradeController::class, 'show']);
Route::prefix('grades')->middleware(['auth:sanctum','role:SuperAdmin'])->group(function () {
    Route::post('/', [GradeController::class, 'store']);
    Route::post('{id}/update', [GradeController::class, 'update']);
    Route::delete('{id}', [GradeController::class, 'destroy']);
});

// ------------------------------------------------------------------------------------------------------

Route::get('subjects', [SubjectController::class, 'index']);
Route::get('subjects/{id}', [SubjectController::class, 'show']);
Route::prefix('subjects')->middleware(['auth:sanctum','role:SuperAdmin'])->group(function () {
    Route::post('/', [SubjectController::class, 'store']);
    Route::post('{id}/update', [SubjectController::class, 'update']);
    Route::delete('{id}', [SubjectController::class, 'destroy']);
});