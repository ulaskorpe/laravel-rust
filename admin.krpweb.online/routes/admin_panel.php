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
   

        Route::prefix('todo')->as('todo.')->group(function () {
            Route::get('/{user_id?}', [TodoController::class, 'index'])->name('index');
            Route::post('/todos', [TodoController::class, 'store'])->name('todos.store');
            Route::put('/todos/{todo}', [TodoController::class, 'update'])->name('todos.update');
            Route::post('/todos/{todo}/complete', [TodoController::class, 'complete'])->name('todos.complete');
            Route::delete('/todos/{todo}', [TodoController::class, 'destroy'])->name('todos.destroy');

        });
        Route::prefix('calendar')->as('calendar.')->group(function () {
            Route::get('/', [CalendarController::class, 'index'])->name('index');
            Route::get('/show-month/{year}/{month}', [CalendarController::class, 'showMonth'])->name('show-month');
            Route::get('/show-year/{year}', [CalendarController::class, 'showYear'])->name('show-year');
            Route::get('/show-day/{calendar_id}', [CalendarController::class, 'showDay'])->name('show-day');
            Route::post('/{calendar_id}/todos', [TodoController::class, 'storeForCalendar'])->name('todos.store');
        });


        Route::prefix('customers')->as('customers.')->group(function () {
            Route::post('/update/{id}', [CustomerController::class, 'update'])->name('update');
            Route::post('/settings-update/{id}', [CustomerController::class, 'settingsUpdate'])->name('settings-update');
            Route::get('/country-autocomplete', [CustomerController::class, 'countryAutocomplete'])->name('country-autocomplete');
            Route::get('/service-autocomplete', [CustomerController::class, 'serviceAutocomplete'])->name('service-autocomplete');
      
            Route::get('/{customerId}/users', [CustomerController::class, 'usersIndex'])->name('users.index');
            Route::post('/{customerId}/users', [CustomerController::class, 'userStore'])->name('users.store');
            Route::post('/{customerId}/users/{userId}', [CustomerController::class, 'userUpdate'])->name('users.update');
            Route::delete('/{customerId}/users/{userId}', [CustomerController::class, 'userDestroy'])->name('users.destroy');
        
        });

 
        Route::prefix('keywords')->as('keywords.')->group(function () {
            Route::get('/', [KeywordController::class, 'index'])->name('index');
            Route::post('/store', [KeywordController::class, 'store'])->name('store');
            Route::delete('/delete/{id}', [KeywordController::class, 'destroy'])->name('destroy');
            Route::post('/toggle-approved/{id}', [KeywordController::class, 'toggleApproved'])->name('toggle-approved');
            Route::get('/autocomplete', [KeywordController::class, 'autocomplete'])->name('autocomplete');
        });


        // contact messages
        Route::get('/messages',[AdminController::class, 'messages'])->name('admin-messages');
        Route::get('/messages-mark-read',[AdminController::class, 'markAsRead'])->name('admin-messages-mark-read');
        Route::get('/message-read/{message_id}', [AdminController::class, 'markAsRead'])
        ->name('admin-messages-mark-read');
        Route::get('/message-view/{id}',[AdminController::class, 'messageDetail'])->name('admin-messages-detail');
        Route::post('/message-reply',[AdminController::class, 'contactPost'])->name('admin-message-reply');
        Route::get('/messages-delete/{id}',[AdminController::class, 'messageDelete'])->name('admin-messages-delete');
        //contact messages end
      
      
        

        Route::prefix('inbox')->as('inbox.')->group(function () {
            
            Route::get('/', [MessageController::class, 'index'])->name('index');
            Route::post('/store', [MessageController::class, 'store'])->name('store');
            Route::get('/get-users-by-customer/{customer_id}', [MessageController::class, 'getUsersByCustomer'])->name('get-users-by-customer');
            Route::post('/message-delete/{message_id}/{box}', [MessageController::class, 'delete'])->name('messages.delete');
            Route::get('/message-read/{message_id}', [MessageController::class, 'markAsRead'])
            ->name('messages.mark-read');
        });
 
        Route::prefix('newsletter')->as('newsletter.')->group(function () {
            Route::get('/', [NewsletterController::class, 'index'])->name('index');
            Route::get('/sendings', [NewsletterController::class, 'newSending'])->name('new-saving');
            Route::get('/sendings/{template_id}', [NewsletterController::class, 'templateSendings'])->name('template-sendings');
            Route::get('/sendings/{template_id}/{sending_id}', [NewsletterController::class, 'showSending'])->name('sending-show');
            Route::delete('/sendings/delete/{id}', [NewsletterController::class, 'destroySending'])->name('destroy-saving');
            Route::post('/sendings/wait/{id}', [NewsletterController::class, 'waitSending'])->name('sending-wait');
            Route::post('/sendings/continue/{id}', [NewsletterController::class, 'continueSending'])->name('sending-continue');
            Route::get('/newsletters-for-template/{template_id}', [NewsletterController::class, 'getNewslettersForTemplate'])->name('newsletters-for-template');
            Route::get('/recipients-partial/{template_id}', [NewsletterController::class, 'recipientsPartial'])->name('recipients-partial');
            Route::post('/store-sending', [NewsletterController::class, 'storeSending'])->name('store-sending');
            Route::post('/store', [NewsletterController::class, 'store'])->name('store');
            Route::put('/update/{id}', [NewsletterController::class, 'update'])->name('update');
            Route::post('/store-subscriber', [NewsletterController::class, 'storeSubscriber'])->name('store-subscriber');
            Route::delete('/delete/{id}', [NewsletterController::class, 'destroy'])->name('destroy');
            Route::delete('/delete-subscriber/{id}', [NewsletterController::class, 'destroySubscriber'])->name('destroy-subscriber');
        });


        // Comments yönetimi
        Route::prefix('comments')->as('comments.')->group(function () {
            Route::get('/', [CommentController::class, 'index'])->name('index');
            Route::get('/{id}', [CommentController::class, 'show'])->name('show');
            Route::put('/{id}', [CommentController::class, 'update'])->name('update');
            Route::get('/toggle-approved/{id}', [CommentController::class, 'toggleApproved'])->name('toggle-approved');
            Route::delete('/{id}', [CommentController::class, 'destroy'])->name('destroy');
        });
        Route::get('/comment-delete/{id}',[AdminController::class, 'commentDelete'])->name('admin-comment-delete');
        Route::get('/comment-confirm/{id}/{confirm}',[AdminController::class, 'commentConfirm'])->name('admin-comment-confirm');
        Route::get('/admin-settings',[AdminController::class, 'admin_settings'])->name('admin-settings');
        Route::get('/check-email/{email}/{id?}',[AdminController::class, 'check_email'])->name('check-email');
        Route::get('/check-phone/{phone}',[AdminController::class, 'check_phone'])->name('check-phone');
        Route::get('/check-old-pw/{pw}',[AdminController::class, 'check_old_pw'])->name('check-old-pw');
        Route::get('/get-websites/{customerId}',[ContentController::class, 'getWebsites'])->name('get-websites');
        Route::get('/get-types/{customerId}/{websiteId}',[ContentController::class, 'getTypes'])->name('get-types');

        Route::group(['prefix'=>'websites' ],function (){
            Route::get('/create', [WebSiteController::class, 'create'])->name('websites.create');
            Route::post('/store', [WebSiteController::class, 'store'])->name('websites.store');
            Route::get('/edit/{id}', [WebSiteController::class, 'edit'])->name('websites.edit');
            Route::post('/update/{id}', [WebSiteController::class, 'update'])->name('websites.update');
            Route::post('/{id}/update-status', [WebSiteController::class, 'updateStatus'])->name('websites.update-status');
            Route::delete('/delete/{id}', [WebSiteController::class, 'destroy'])->name('websites.destroy');
        });
      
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
      
        
        Route::get('/profile',[AdminController::class, 'profile'])->name('profile');
        Route::get('/settings',[AdminController::class, 'settings'])->name('settings');
        Route::post('/profile',[AdminController::class, 'profile_post'])->name('profile-post');
        Route::post('/settings',[AdminController::class, 'settings_post'])->name('settings-post');
        Route::post('/password-post',[AdminController::class, 'password_post'])->name('password-post');

        // Website değiştirme route'u - admin panel için
        Route::post('/change-website',[AdminController::class, 'changeWebsite'])->name('change-website');
        // Müşteri değiştirme route'u - categories vb. sayfalarda kullanılır
        Route::post('/change-customer',[AdminController::class, 'changeCustomer'])->name('change-customer');

        // Customer routes - admin panel için (sudo olmayan adminler için)


        Route::get('/',[DashboardController::class, 'index'])->name('dashboard');
        Route::get('/get-graphs',[DashboardController::class, 'getGraphs'])->name('get-graphs');
        Route::get('/push-notify',[HomeController::class, 'pushNotify'])->name('push-notify');
        Route::post('/logout',[AuthController::class,'logout'])->name('logout');

 
 


    });
