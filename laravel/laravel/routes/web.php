<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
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

Route::middleware('auth')->group(function () {
    Route::patch('/api/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/api/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::patch('/api/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/api/settings/avatar', [SettingsController::class, 'avatar'])->name('settings.avatar');
});

Route::middleware(['auth', 'role:super-admin'])->group(function () {
    Route::post('/api/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/api/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
});

Route::middleware(['auth', 'role:super-admin|admin'])->group(function () {
    Route::get('/api/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/api/customers/{customer}/suspend', [CustomerController::class, 'suspend'])->name('customers.suspend');
    Route::post('/api/customers/{customer}/unsuspend', [CustomerController::class, 'unsuspend'])->name('customers.unsuspend');
    Route::get('/api/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::post('/api/companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::put('/api/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
    Route::post('/api/companies/{company}/suspend', [CompanyController::class, 'suspend'])->name('companies.suspend');
    Route::post('/api/companies/{company}/unsuspend', [CompanyController::class, 'unsuspend'])->name('companies.unsuspend');
    Route::get('/api/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/api/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/api/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/api/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
    Route::post('/api/users/{user}/unsuspend', [UserController::class, 'unsuspend'])->name('users.unsuspend');
});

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
