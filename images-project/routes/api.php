<?php

use App\Http\Controllers\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MediaApiController;
use App\Http\Controllers\Admin\SWATController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });



//Route::post('/register',[AuthController::class,'register'])->name('register');


// Route::group(['middleware'=>['auth:sanctum']],function(){
//     Route::post('/logout',[AuthController::class,'logout'])->name('admin-logout-post');
//     Route::resource('/tasks',TaskController::class);
// });

// IMAGE_SERVER API Routes
Route::post('/upload', [MediaApiController::class, 'upload'])->name('api.media.upload');
Route::post('/product-upload', [MediaApiController::class, 'productUpload'])->name('api.media.product-upload');
Route::post('/site-status-upload', [MediaApiController::class, 'siteStatusUpload'])->name('api.media.site-status-upload');
Route::post('/admin-avatar-upload', [MediaApiController::class, 'adminAvatarUpload'])->name('api.media.admin-avatar-upload');
Route::delete('/delete/{id}', [MediaApiController::class, 'delete'])->name('api.media.delete');
Route::delete('/delete-product/{id}', [MediaApiController::class, 'deleteProduct'])->name('api.media.delete-product');
Route::get('/get-file/{id}', [MediaApiController::class, 'getFile'])->name('api.media.get-file');


// Product media
Route::get('/get-product-file/{id}', [MediaApiController::class, 'getProductFile'])->name('api.media.get-product-file');
Route::delete('/delete-product/{id}', [MediaApiController::class, 'deleteProduct'])->name('api.media.delete-product');





Route::group(['prefix' => 'swat', 'middleware' => ['swat.token']], function () {
   // Route::post('/update-password', [SWATController::class, 'updatePassword'])->name('api.swat.update-password');
});
