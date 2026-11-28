<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('app');
})->name('login');

// Catch-all route to serve the Vue 3 SPA (excluding /api routes)
Route::get('/{any?}', function () {
    return view('app');
})->where('any', '^(?!api).*$');
