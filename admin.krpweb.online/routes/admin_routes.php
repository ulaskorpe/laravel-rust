<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;

Route::prefix('admins')->as('sudo.')->group(function () {
    Route::get('/list', [AdminController::class, 'adminList'])->name('admin-list');
    Route::get('/admin-create', [AdminController::class, 'adminCreate'])->name('admin-create');
    Route::get('/admin-edit/{admin}', [AdminController::class, 'adminEdit'])->name('admin-edit');
    Route::post('/admin-post', [AdminController::class, 'adminPost'])->name('admin-post');
    Route::post('/admin-info-update/{admin}', [AdminController::class, 'adminInfoUpdate'])->name('admin-info-update');
    Route::post('/admin-ban-update/{admin}', [AdminController::class, 'adminBanUpdate'])->name('admin-ban-update');
    Route::post('/admin-password-update/{admin}', [AdminController::class, 'adminPasswordUpdate'])->name('admin-password-update');
    Route::post('/admin-send-message/{admin}', [AdminController::class, 'adminSendMessage'])->name('admin-send-message');
    Route::delete('/admin-delete/{admin}', [AdminController::class, 'adminDelete'])->name('admin-delete');
});
