<?php

use Illuminate\Support\Facades\Route;
use Modules\Task\Http\Controllers\ChildTaskController;
use Modules\Task\Http\Controllers\TaskController;

Route::prefix('tasks')->middleware('auth:sanctum')->group(function () {

    Route::middleware('role:Parent')->group(function () {
        Route::get('/child-summary', [TaskController::class, 'childTaskSummary']);
        
        Route::get('/my-tasks', [TaskController::class, 'myTasks']);
        Route::get('/{id}', [TaskController::class, 'show']);
        Route::post('/', [TaskController::class, 'store']);
        Route::post('/update/{id}', [TaskController::class, 'update']);
        Route::delete('/{id}', [TaskController::class, 'destroy']);

        Route::post('/{task_id}/approve', [TaskController::class, 'approveTask']);
        Route::post('/{task_id}/reject', [TaskController::class, 'rejectTask']);
        Route::post('/transfer-to-child', [TaskController::class, 'transferToChild']);

    });

    Route::middleware('role:Child')->group(function () {
        Route::get('/child/my-tasks', [ChildTaskController::class, 'myTasks']);
        Route::post('/child/task-complete', [ChildTaskController::class, 'completeTask']);
    });

});
