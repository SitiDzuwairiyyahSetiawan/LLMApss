<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Landing Page
Route::get('/', function () {
    return view('welcome');
});

// Dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Protected Routes
Route::middleware(['auth', 'verified'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AI Chat Routes
    |--------------------------------------------------------------------------
    */

    Route::get('/chat', [ChatController::class, 'index'])
        ->name('chat.index');

    Route::post('/chat/sessions', [ChatController::class, 'storeSession'])
        ->name('chat.sessions.store');

    Route::delete('/chat/sessions/{chatSession}', [ChatController::class, 'destroySession'])
        ->name('chat.sessions.destroy');

    Route::post('/chat/sessions/{chatSession}/messages', [ChatController::class, 'storeMessage'])
        ->name('chat.messages.store');


    /*
    |--------------------------------------------------------------------------
    | AI Persona Routes
    |--------------------------------------------------------------------------
    */

    Route::resource('personas', PersonaController::class)
        ->except(['show']);

});


/*
|--------------------------------------------------------------------------
| Profile Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

});


// Authentication Routes
require __DIR__.'/auth.php';