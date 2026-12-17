<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
 
use App\Http\Controllers\Admin\KeywordController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Admin\WebSiteController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\HomeController;


    Route::get('/remember-me',[AuthController::class, 'remember_me'])->name('remember-me');
    Route::post('/login-post',[AuthController::class,'login_post'])->name('admin-login-post');
    Route::get('/admin-login',[AuthController::class,'login'])->name('admin-login');
    Route::get('/change-language/{locale}',[AuthController::class,'changeLanguage'])->name('admin-change-language');
    Route::get('/captcha/{image}',[AuthController::class,'captchaImage'])->name('captcha-image');
    Route::get('/refresh-captcha',[AuthController::class,'refreshCaptcha'])->name('refresh-captcha');
    Route::post('/forget-password',[AuthController::class,'forgetPasswordPost'])->name('admin-forget-password');
    Route::get('/product-media/{id}', [MediaController::class, 'getProductFile'])
        ->name('product-media.show')
        ->where('id', '[0-9]+');

   
    Route::group([ 'middleware'=>['auth:admin','checkAdmin']],function (){
        Route::get('/customer-settings',[AdminCustomerController::class, 'customerSettings'])
        ->name('customer-settings');

      Route::get('/test-email',[HomeController::class, 'testEmail'])->name('test-email');

        Route::post('/customer-settings-post',[AdminCustomerController::class, 'customerSettingsPost'])
        ->name('customer-settings-post');


        Route::get('/notifications',[AdminController::class, 'notifications'])->name('notifications');
   

       
      
         require __DIR__ . '/content_routes.php';
         require __DIR__ . '/category_routes.php';
         require __DIR__ . '/user_routes.php';
         require __DIR__ . '/product_routes.php';
         require __DIR__ . '/admin_routes.php';

        
  
        // Media Library routes
        Route::get('/media-library', [\App\Http\Controllers\MediaLibraryController::class, 'index'])->name('media-library');
        Route::post('/media-library/upload', [\App\Http\Controllers\MediaLibraryController::class, 'uploadMedia'])->name('media-library.upload');
        Route::delete('/media-library/{id}', [\App\Http\Controllers\MediaLibraryController::class, 'deleteMedia'])->name('media-library.delete');
        Route::post('/media-library/delete-multiple', [\App\Http\Controllers\MediaLibraryController::class, 'deleteMultiple'])->name('media-library.delete-multiple');
        Route::get('/media-library/product-media/{id}', [\App\Http\Controllers\MediaLibraryController::class, 'showProductMedia'])
            ->name('media-library.product-media.show')
            ->where('id', '[0-9]+');
      
         

 
 


    });
