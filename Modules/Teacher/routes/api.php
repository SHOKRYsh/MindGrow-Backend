<?php

use Illuminate\Support\Facades\Route;
use Modules\Teacher\Http\Controllers\AssignmentController;
use Modules\Teacher\Http\Controllers\HomeWorkController;
use Modules\Teacher\Http\Controllers\TeacherController;


Route::get('/teachers', [TeacherController::class, 'index']);
Route::get('/teachers/{id}', [TeacherController::class, 'show'])->where('id', '[0-9]+');

Route::prefix('teachers')->middleware(['auth:sanctum', 'role:Teacher'])->group(function () {
    Route::post('/', [TeacherController::class, 'store']);
    Route::post('{id}/update', [TeacherController::class, 'update']);
    Route::delete('{id}', [TeacherController::class, 'destroy']);
    Route::get('/my-grade-subjects', [TeacherController::class, 'showMyGradeSubjects']);
    Route::get('/students-grade/{id}', [TeacherController::class, 'getStudentsOfGrade']);
});

//-------------------------------------------------------------------------------------------------------

Route::middleware(['auth:sanctum','role:Teacher'])->prefix('assignments')->group(function () {
    Route::get('/', [AssignmentController::class, 'index']);
    Route::get('/{id}', [AssignmentController::class, 'show'])->where('id', '[0-9]+');
    Route::post('/', [AssignmentController::class, 'store']);
    Route::post('/{id}/update', [AssignmentController::class, 'update']);
    Route::delete('/{id}', [AssignmentController::class, 'destroy']);
    Route::get('/{id}/statistics', [AssignmentController::class, 'assignmentStatistics']);
    Route::get('/statistics/child/{id}', [AssignmentController::class, 'assignmentStatisticsForChild']);
    Route::get('/homeworks', [AssignmentController::class, 'getLastHomeWorks']);

    Route::post('/homework/{id}/grade', [AssignmentController::class, 'gradeHomework']);
});

//------------------------------------------------------------------------------------------------------

Route::middleware(['auth:sanctum','role:Parent'])->prefix('homeworks')->group(function () {
    Route::get('/', [HomeWorkController::class, 'index']);
    Route::get('/{id}', [HomeWorkController::class, 'show']);
    Route::post('/', [HomeWorkController::class, 'store']);
    Route::post('/{id}/update', [HomeWorkController::class, 'update']);
    Route::delete('/{id}', [HomeWorkController::class, 'destroy']);
});