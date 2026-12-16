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
Route::get('/patients',[HomeController::class,'patients'])->name('patients');
Route::get('/send-krp-email',[HomeController::class,'sendEmail'])->name('send-krp-email');
Route::get('/generate-content/{type_id}/{limit?}',[HomeController::class,'generateContent'])->name('generate-content');
Route::get('/reorder-content/{type_id}',[HomeController::class,'reorderContent'])->name('reorder-content');

//Route::get('/admin-panel',[DashboardController::class, 'index'])->name('admin-index');
//Route::post('/register',[AuthController::class,'register'])->name('register');

Route::get('/test',[HomeController::class,'testEmail'])->name('test');

// Profil/medya dosyası gösterimi - profil avatarı kendi storage'dan, diğerleri IMAGE_SERVER'dan (tanımlıysa)
Route::get('/media/{id}', [MediaController::class, 'show'])->name('media.show');

require __DIR__ . '/admin_panel.php';
// Medya/video API: routes/api.php içinde media_routes yüklenir (web ile çift tanım olmasın)
//require __DIR__ . '/sudo_panel.php';
