<?php

use App\Http\Controllers\MediaApiController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Media API Routes (IMAGE_SERVER projesinde kullanılır)
|--------------------------------------------------------------------------
*/

// Media (post media)
Route::post('/upload', [MediaApiController::class, 'upload'])->name('api.media.upload');
Route::post('/product-upload', [MediaApiController::class, 'productUpload'])->name('api.media.product-upload');
Route::post('/site-status-upload', [MediaApiController::class, 'siteStatusUpload'])->name('api.media.site-status-upload');
Route::post('/admin-avatar-upload', [MediaApiController::class, 'adminAvatarUpload'])->name('api.media.admin-avatar-upload');
Route::post('/user-avatar-upload', [MediaApiController::class, 'userAvatarUpload'])->name('api.media.user-avatar-upload');
Route::delete('/delete/{id}', [MediaApiController::class, 'delete'])->name('api.media.delete');
Route::get('/get-file/{id}', [MediaApiController::class, 'getFile'])->name('api.media.get-file');

// Video API (IMAGE_SERVER — simülasyon)
Route::post('/video-upload', [VideoController::class, 'upload'])->name('api.media.video-upload');
Route::delete('/delete-video/{id}', [VideoController::class, 'delete'])->name('api.media.delete-video');
Route::get('/get-video-file/{id}', [VideoController::class, 'getFile'])->name('api.media.get-video-file');

// Product media
Route::get('/get-product-file/{id}', [MediaApiController::class, 'getProductFile'])->name('api.media.get-product-file');
Route::delete('/delete-product/{id}', [MediaApiController::class, 'deleteProduct'])->name('api.media.delete-product');
