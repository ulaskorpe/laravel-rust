<?php



use Illuminate\Support\Facades\Route;

//use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Route::get('/', function () {
//     return view('admin/index');
// });

Route::get('/syslog/{key?}',[HomeController::class,'sysLog'])->name('syslog-user');

//Route::get('/admin-panel',[DashboardController::class, 'index'])->name('admin-index');
//Route::post('/register',[AuthController::class,'register'])->name('register');

Route::post('/test',[HomeController::class,'login_post'])->name('test');

// IMAGE_SERVER routes - Media dosyasını gösterir (IMAGE_SERVER'da çalışır, auth kontrolü yok)
// Route::get('/get-files/{id}', [MediaController::class, 'getFile'])->name('media.get-file')->where('id', '[0-9]+');
 Route::get('/media/{id}', [MediaController::class, 'getFile'])->name('media.show')->where('id', '[0-9]+');
// Route::get('/product-media/{id}', [MediaController::class, 'getProductFile'])->name('product-media.show')->where('id', '[0-9]+');


require __DIR__ . '/media_routes.php';
require __DIR__ . '/sudo_panel.php';
