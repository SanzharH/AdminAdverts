<?php

namespace App\Providers;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // ID в URL — только цифры. Иначе /users/5abc через route model binding
        // выполнит WHERE id = '5abc', MySQL приведёт строку к 5 и откроет чужую карточку.
        Route::pattern('user', '[0-9]+');
        Route::pattern('category', '[0-9]+');
        Route::pattern('advert', '[0-9]+');
        Route::pattern('service', '[0-9]+');

        // Счётчик «на модерации» рядом со ссылкой «Объявления» в шапке — один COUNT на страницу.
        View::composer('layouts.app', function ($view) {
            $view->with('moderationCount', Advert::where('status', AdvertStatus::Moderation)->count());
        });
    }
}
