<?php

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
