<?php

use App\Modules\Business\Http\Controllers\BusinessController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/businesses/create', [BusinessController::class, 'create'])
    ->name('businesses.create');

Route::post('/businesses', [BusinessController::class, 'store'])
    ->name('businesses.store');
