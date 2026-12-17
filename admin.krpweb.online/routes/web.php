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

 
//Route::get('/admin-panel',[DashboardController::class, 'index'])->name('admin-index');
//Route::post('/register',[AuthController::class,'register'])->name('register');
 
// Profil/medya dosyası gösterimi - profil avatarı kendi storage'dan, diğerleri IMAGE_SERVER'dan (tanımlıysa)
Route::get('/media/{id}', [MediaController::class, 'show'])->name('media.show');

require __DIR__ . '/admin_panel.php';
// Medya/video API: routes/api.php içinde media_routes yüklenir (web ile çift tanım olmasın)
//require __DIR__ . '/sudo_panel.php';
