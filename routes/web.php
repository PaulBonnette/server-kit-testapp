<?php

use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\SelfcheckController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Everything the app writes, written once: 200 when all of it works, 500 otherwise.
Route::get('/selfcheck', SelfcheckController::class)->middleware('throttle:30,1');

// A document's private file: logged in only (the Filament login).
Route::get('/documents/{document}/private', PrivateFileController::class)
    ->middleware('auth')
    ->name('documents.private');

// For server-kit's selftest: the same login and disks as the panel, over plain HTTP.
Route::prefix('exercise')->middleware('throttle:60,1')->group(function () {
    Route::get('session', [ExerciseController::class, 'session']);
    Route::post('login', [ExerciseController::class, 'login']);
    Route::middleware('auth')->group(function () {
        Route::post('documents', [ExerciseController::class, 'store']);
        Route::delete('documents/{document}', [ExerciseController::class, 'destroy']);
        Route::get('runs', [ExerciseController::class, 'runs']);
        Route::post('jobs', [ExerciseController::class, 'job']);
    });
});
