<?php

use App\Http\Controllers\Admin\AzureConfigController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\ConversationTurnController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [HomeController::class, 'index'])->name('home');

    Route::get('/conversaciones', [ConversationController::class, 'index'])->name('conversations.index');
    Route::post('/conversaciones', [ConversationController::class, 'store'])->name('conversations.store');
    Route::get('/conversaciones/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::post('/conversaciones/{conversation}/primer-turno', [ConversationTurnController::class, 'first'])->name('conversations.first-turn');
    Route::post('/conversaciones/{conversation}/turnos', [ConversationTurnController::class, 'store'])->name('conversations.turns.store');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
        Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/azure', [AzureConfigController::class, 'edit'])->name('azure.edit');
        Route::put('/azure', [AzureConfigController::class, 'update'])->name('azure.update');
    });
});
