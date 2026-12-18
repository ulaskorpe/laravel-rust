<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategoryTypeController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\ContentTypeController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\CounterController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\LoginLogController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MediaLibraryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SystemRecordController;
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
    Route::get('/api/media-library', [MediaLibraryController::class, 'index'])->name('media-library.index');
    Route::post('/api/media-library', [MediaLibraryController::class, 'store'])->name('media-library.store');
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

Route::middleware(['auth', 'role:super-admin'])->group(function () {
    Route::get('/api/system/activity/options', [ActivityLogController::class, 'options'])->name('activity.options');
    Route::get('/api/system/activity/users', [ActivityLogController::class, 'users'])->name('activity.users');
    Route::get('/api/system/activity', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::post('/api/system/activity', [ActivityLogController::class, 'store'])->name('activity.store');
    Route::get('/api/system/activity/{activity}', [ActivityLogController::class, 'show'])->whereNumber('activity')->name('activity.show');
    Route::put('/api/system/activity/{activity}', [ActivityLogController::class, 'update'])->whereNumber('activity')->name('activity.update');
    Route::delete('/api/system/activity/{activity}', [ActivityLogController::class, 'destroy'])->whereNumber('activity')->name('activity.destroy');
    Route::get('/api/system/login-logs/options', [LoginLogController::class, 'options'])->name('login-logs.options');
    Route::get('/api/system/login-logs/users', [LoginLogController::class, 'users'])->name('login-logs.users');
    Route::get('/api/system/login-logs', [LoginLogController::class, 'index'])->name('login-logs.index');
    Route::get('/api/system/counters/options', [CounterController::class, 'options'])->name('counters.options');
    Route::get('/api/system/counters', [CounterController::class, 'index'])->name('counters.index');
    Route::post('/api/system/counters', [CounterController::class, 'store'])->name('counters.store');
    Route::get('/api/system/counters/{counter}', [CounterController::class, 'show'])->whereNumber('counter')->name('counters.show');
    Route::put('/api/system/counters/{counter}', [CounterController::class, 'update'])->whereNumber('counter')->name('counters.update');
    Route::delete('/api/system/counters/{counter}', [CounterController::class, 'destroy'])->whereNumber('counter')->name('counters.destroy');
    Route::get('/api/system/{resource}/options', [SystemRecordController::class, 'options'])->name('system.options');
    Route::get('/api/system/{resource}', [SystemRecordController::class, 'index'])->name('system.index');
    Route::post('/api/system/{resource}', [SystemRecordController::class, 'store'])->name('system.store');
    Route::get('/api/system/{resource}/{record}', [SystemRecordController::class, 'show'])->whereNumber('record')->name('system.show');
    Route::put('/api/system/{resource}/{record}', [SystemRecordController::class, 'update'])->whereNumber('record')->name('system.update');
    Route::delete('/api/system/{resource}/{record}', [SystemRecordController::class, 'destroy'])->whereNumber('record')->name('system.destroy');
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

Route::middleware(['auth', 'permission:category-types.manage'])->group(function () {
    Route::post('/api/category-types', [CategoryTypeController::class, 'store'])->name('category-types.store');
    Route::put('/api/category-types/{categoryType}', [CategoryTypeController::class, 'update'])->name('category-types.update');
    Route::delete('/api/category-types/{categoryType}', [CategoryTypeController::class, 'destroy'])->name('category-types.destroy');
});

Route::middleware(['auth', 'permission:category-types.view'])->group(function () {
    Route::get('/api/category-types', [CategoryTypeController::class, 'index'])->name('category-types.index');
    Route::get('/api/category-types/{categoryType}', [CategoryTypeController::class, 'show'])->name('category-types.show');
});

Route::middleware(['auth', 'permission:categories.manage'])->group(function () {
    Route::post('/api/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::post('/api/categories/{category}/keywords', [KeywordController::class, 'attachCategory'])->name('categories.keywords.attach');
    Route::delete('/api/categories/{category}/keywords/{keyword}', [KeywordController::class, 'detachCategory'])->name('categories.keywords.detach');
    Route::match(['put', 'post'], '/api/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/api/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
});

Route::middleware(['auth', 'permission:categories.view'])->group(function () {
    Route::get('/api/categories/types', [CategoryController::class, 'types'])->name('categories.types');
    Route::get('/api/categories/tree', [CategoryController::class, 'tree'])->name('categories.tree');
    Route::get('/api/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/api/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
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
