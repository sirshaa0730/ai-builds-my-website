<?php

use App\Modules\Business\Http\Controllers\BusinessController;
use App\Modules\Sources\Http\Controllers\BusinessSourceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/businesses/create', [BusinessController::class, 'create'])
    ->name('businesses.create');

Route::post('/businesses', [BusinessController::class, 'store'])
    ->name('businesses.store');

Route::prefix('/businesses/{business}/sources')
    ->name('businesses.sources.')
    ->group(function (): void {
        Route::get('/', [BusinessSourceController::class, 'index'])
            ->name('index');

        Route::post('/files', [BusinessSourceController::class, 'storeFile'])
            ->name('files.store');

        Route::post('/urls', [BusinessSourceController::class, 'storeUrl'])
            ->name('urls.store');

        Route::delete('/{source}', [BusinessSourceController::class, 'destroy'])
            ->scopeBindings()
            ->name('destroy');
    });
