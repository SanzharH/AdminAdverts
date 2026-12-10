<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'moderator'])->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::resource('categories', CategoryController::class)->except('show');

    // Только POST: CSRF-токен проверяется middleware группы web.
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
