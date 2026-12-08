<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::post('/api/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest')
    ->name('login.store');

Route::post('/api/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/api/user', [AuthenticatedSessionController::class, 'show'])
    ->middleware('auth')
    ->name('user');

Route::view('/auth/login', 'app')
    ->middleware('guest')
    ->name('login');

Route::view('/auth/access', 'app')->name('access');
Route::view('/auth/error', 'app')->name('error');
Route::view('/pages/notfound', 'app')->name('notfound');

Route::middleware(['auth', 'role:super-admin|admin'])->group(function () {
    Route::view('/{any?}', 'app')
        ->where('any', '^(?!api(/|$)).*$')
        ->name('spa');
});
