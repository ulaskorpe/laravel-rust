<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MediaApiController;

/*
|--------------------------------------------------------------------------
| Media API Routes (IMAGE_SERVER projesinde kullanılır)
|--------------------------------------------------------------------------
| upload, get-file, delete -> media tablosu
| upload-product-media, get-product-file, delete-product-media -> product_media tablosu
*/

// Media (post media)
Route::post('/upload', [MediaApiController::class, 'upload'])->name('api.media.upload');
Route::post('/site-status-upload', [MediaApiController::class, 'siteStatusUpload'])->name('api.media.site-status-upload');
Route::post('/admin-avatar-upload', [MediaApiController::class, 'adminAvatarUpload'])->name('api.media.admin-avatar-upload');
Route::delete('/delete/{id}', [MediaApiController::class, 'delete'])->name('api.media.delete');
Route::get('/get-file/{id}', [MediaApiController::class, 'getFile'])->name('api.media.get-file');
Route::get('/get-files/{id}', [MediaApiController::class, 'getFile'])->name('api.media.get-file');
Route::get('/media/{id}', [MediaApiController::class, 'getFile'])->name('api.media.get-file');

// Product media
Route::post('/upload-product-media', [MediaApiController::class, 'uploadProductMedia'])->name('api.media.upload-product-media');
Route::get('/get-product-file/{id}', [MediaApiController::class, 'getProductMediaFile'])->name('api.media.get-product-file');
Route::delete('/delete-product-media/{id}', [MediaApiController::class, 'deleteProductMedia'])->name('api.media.delete-product-media');
