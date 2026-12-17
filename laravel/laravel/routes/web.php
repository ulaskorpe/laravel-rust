<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\ContentTypeController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/api/captcha', [CaptchaController::class, 'show'])
    ->middleware('guest')
    ->name('login.captcha');

Route::post('/api/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest')
    ->name('login.store');

Route::post('/api/forgot-password', [PasswordResetController::class, 'sendLink'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('password.email');

Route::post('/api/reset-password', [PasswordResetController::class, 'reset'])
    ->middleware(['guest', 'throttle:10,1'])
    ->name('password.update');

Route::post('/api/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/api/user', [AuthenticatedSessionController::class, 'show'])
    ->middleware('auth')
    ->name('user');

Route::middleware('auth')->group(function () {
    Route::get('/api/dashboard/counters', [DashboardController::class, 'counters'])->name('dashboard.counters');
    Route::post('/api/dashboard/refresh', [DashboardController::class, 'refresh'])->name('dashboard.refresh');
    Route::patch('/api/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/api/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::patch('/api/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/api/settings/avatar', [SettingsController::class, 'avatar'])->name('settings.avatar');
    Route::get('/api/contents/navigation', [ContentController::class, 'navigation'])->name('contents.navigation');
    Route::get('/api/contents/form', [ContentController::class, 'form'])->name('contents.form');
    Route::get('/api/contents/youtube', [ContentController::class, 'youtube'])->name('contents.youtube');
    Route::get('/api/contents', [ContentController::class, 'index'])->name('contents.index');
    Route::post('/api/contents', [ContentController::class, 'store'])->name('contents.store');
    Route::get('/api/contents/{content}', [ContentController::class, 'show'])->name('contents.show');
    Route::match(['put', 'post'], '/api/contents/{content}', [ContentController::class, 'update'])->name('contents.update');
    Route::delete('/api/contents/{content}', [ContentController::class, 'destroy'])->name('contents.destroy');
    Route::post('/api/contents/{content}/keywords', [KeywordController::class, 'attach'])->name('contents.keywords.attach');
    Route::delete('/api/contents/{content}/keywords/{keyword}', [KeywordController::class, 'detach'])->name('contents.keywords.detach');
    Route::get('/api/keywords', [KeywordController::class, 'index'])->name('keywords.index');
    Route::post('/api/keywords', [KeywordController::class, 'store'])->name('keywords.store');
    Route::get('/api/keywords/suggest', [KeywordController::class, 'suggest'])->name('keywords.suggest');
    Route::delete('/api/keywords/{keyword}', [KeywordController::class, 'destroy'])->name('keywords.destroy');
    Route::post('/api/keywords/{keyword}/approve', [KeywordController::class, 'approve'])->name('keywords.approve');
    Route::get('/api/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/api/conversations/{conversation}/messages', [ConversationController::class, 'messages'])->name('conversations.messages');
});

Route::middleware(['auth', 'permission:customers.manage'])->group(function () {
    Route::post('/api/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/api/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
});

Route::middleware(['auth', 'permission:customers.suspend'])->group(function () {
    Route::post('/api/customers/{customer}/suspend', [CustomerController::class, 'suspend'])->name('customers.suspend');
    Route::post('/api/customers/{customer}/unsuspend', [CustomerController::class, 'unsuspend'])->name('customers.unsuspend');
});

Route::middleware(['auth', 'permission:customers.view'])->group(function () {
    Route::get('/api/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/api/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/api/customers/{customer}/companies', [CustomerController::class, 'companies'])->name('customers.companies');
    Route::get('/api/customers/{customer}/users', [CustomerController::class, 'users'])->name('customers.users');
});

Route::middleware(['auth', 'permission:companies.manage'])->group(function () {
    Route::post('/api/companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::put('/api/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
});

Route::middleware(['auth', 'permission:companies.suspend'])->group(function () {
    Route::post('/api/companies/{company}/suspend', [CompanyController::class, 'suspend'])->name('companies.suspend');
    Route::post('/api/companies/{company}/unsuspend', [CompanyController::class, 'unsuspend'])->name('companies.unsuspend');
});

Route::middleware(['auth', 'permission:companies.view'])->group(function () {
    Route::get('/api/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('/api/companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::get('/api/companies/{company}/users', [CompanyController::class, 'users'])->name('companies.users');
});

Route::middleware(['auth', 'permission:users.manage'])->group(function () {
    Route::post('/api/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/api/users/{user}', [UserController::class, 'update'])->name('users.update');
});

Route::middleware(['auth', 'permission:users.suspend'])->group(function () {
    Route::post('/api/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
    Route::post('/api/users/{user}/unsuspend', [UserController::class, 'unsuspend'])->name('users.unsuspend');
});

Route::middleware(['auth', 'permission:users.view'])->group(function () {
    Route::get('/api/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/api/users/{user}', [UserController::class, 'show'])->name('users.show');
});

Route::middleware(['auth', 'permission:websites.manage'])->group(function () {
    Route::post('/api/websites', [WebsiteController::class, 'store'])->name('websites.store');
    Route::delete('/api/websites/{website}', [WebsiteController::class, 'destroy'])->name('websites.destroy');
});

Route::middleware(['auth', 'permission:websites.update'])->group(function () {
    Route::put('/api/websites/{website}', [WebsiteController::class, 'update'])->name('websites.update');
    Route::post('/api/websites/{website}/logo', [WebsiteController::class, 'logo'])->name('websites.logo');
    Route::get('/api/websites/{website}/media', [MediaController::class, 'index'])->name('websites.media.index');
    Route::post('/api/websites/{website}/media', [MediaController::class, 'store'])->name('websites.media.store');
});

Route::get('/media/{media}', [MediaController::class, 'show'])
    ->whereNumber('media')
    ->name('media.show');

Route::middleware(['auth', 'permission:websites.view'])->group(function () {
    Route::get('/api/websites', [WebsiteController::class, 'index'])->name('websites.index');
    Route::get('/api/websites/{website}', [WebsiteController::class, 'show'])->name('websites.show');
});

Route::middleware(['auth', 'permission:content-types.manage'])->group(function () {
    Route::post('/api/content-types', [ContentTypeController::class, 'store'])->name('content-types.store');
    Route::put('/api/content-types/{contentType}', [ContentTypeController::class, 'update'])->name('content-types.update');
    Route::delete('/api/content-types/{contentType}', [ContentTypeController::class, 'destroy'])->name('content-types.destroy');
});

Route::middleware(['auth', 'permission:content-types.view'])->group(function () {
    Route::get('/api/content-types', [ContentTypeController::class, 'index'])->name('content-types.index');
    Route::get('/api/content-types/catalog', [ContentTypeController::class, 'catalog'])->name('content-types.catalog');
    Route::get('/api/content-types/menu-orders', [ContentTypeController::class, 'menuOrders'])->name('content-types.menu-orders');
    Route::get('/api/content-types/{contentType}', [ContentTypeController::class, 'show'])->name('content-types.show');
});

Route::view('/auth/login', 'app')
    ->middleware('guest')
    ->name('login');

Route::view('/auth/forgot-password', 'app')
    ->middleware('guest')
    ->name('password.request');

Route::view('/auth/reset-password/{token}', 'app')
    ->middleware('guest')
    ->name('password.reset');

Route::view('/auth/access', 'app')->name('access');
Route::view('/auth/error', 'app')->name('error');
Route::view('/pages/notfound', 'app')->name('notfound');

Route::middleware('auth')->group(function () {
    Route::view('/{any?}', 'app')
        ->where('any', '^(?!api(/|$)).*$')
        ->name('spa');
});
