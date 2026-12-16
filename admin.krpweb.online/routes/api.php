<?php

use App\Http\Controllers\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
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

// IMAGE_SERVER API Routes (media + product_media) - media_routes.php'den yüklenir
require __DIR__ . '/media_routes.php';

Route::group(['prefix' => 'swat', 'middleware' => ['swat.token']], function () {
    Route::post('/update-password', [SWATController::class, 'updatePassword'])->name('api.swat.update-password');
});