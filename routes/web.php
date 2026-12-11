<?php

use App\Http\Controllers\AdvertController;
use App\Http\Controllers\AdvertServiceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'moderator'])->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::resource('categories', CategoryController::class)->except('show');

    Route::get('/adverts', [AdvertController::class, 'index'])->name('adverts.index');
    Route::get('/adverts/export', [AdvertController::class, 'export'])->name('adverts.export');
    Route::get('/adverts/{advert}', [AdvertController::class, 'show'])->name('adverts.show');
    Route::post('/adverts/{advert}/status', [AdvertController::class, 'changeStatus'])->name('adverts.status');

    Route::post('/adverts/{advert}/services', [AdvertServiceController::class, 'store'])->name('adverts.services.store');
    // scopeBindings: {service} ищется только среди услуг этого {advert}.
    Route::post('/adverts/{advert}/services/{service}/cancel', [AdvertServiceController::class, 'cancel'])
        ->scopeBindings()
        ->name('adverts.services.cancel');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');

    // Только POST: CSRF-токен проверяется middleware группы web.
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
