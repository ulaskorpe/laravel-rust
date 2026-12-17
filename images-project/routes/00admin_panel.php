<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\TypeController as AdminTypeController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\KeywordController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Admin\WebSiteController;
use App\Http\Controllers\AdminCustomerController;
    Route::get('/remember-me',[AuthController::class, 'remember_me'])->name('remember-me');
    Route::post('/login-post',[AuthController::class,'login_post'])->name('admin-login-post');
    Route::get('/admin-login',[AuthController::class,'login'])->name('admin-login');
    Route::get('/change-language/{locale}',[AuthController::class,'changeLanguage'])->name('admin-change-language');
    Route::get('/captcha/{image}',[AuthController::class,'captchaImage'])->name('captcha-image');
    Route::get('/refresh-captcha',[AuthController::class,'refreshCaptcha'])->name('refresh-captcha');


    Route::group([ 'middleware'=>['auth:admin','checkAdmin']],function (){

        Route::get('/customer-settings',[AdminCustomerController::class, 'customerSettings'])
        ->name('customer-settings');

        Route::post('/customer-settings-post',[AdminCustomerController::class, 'customerSettingsPost'])
        ->name('customer-settings-post');


        Route::get('/notifications',[AdminController::class, 'notifications'])->name('notifications');
        Route::get('/messages',[AdminController::class, 'messages'])->name('admin-messages');

        // Comments yönetimi
        Route::prefix('comments')->as('comments.')->group(function () {
            Route::get('/', [CommentController::class, 'index'])->name('index');
            Route::get('/{id}', [CommentController::class, 'show'])->name('show');
            Route::put('/{id}', [CommentController::class, 'update'])->name('update');
            Route::get('/toggle-approved/{id}', [CommentController::class, 'toggleApproved'])->name('toggle-approved');
            Route::delete('/{id}', [CommentController::class, 'destroy'])->name('destroy');
        });
        Route::get('/newsletter',[AdminController::class, 'newsletter'])->name('newsletter-list');
        Route::get('/newsletter-delete/{id}',[AdminController::class, 'newsletterDelete'])->name('admin-newsletter-delete');
        Route::get('/message-view/{id}',[AdminController::class, 'messageDetail'])->name('admin-messages-detail');
        Route::post('/message-reply',[AdminController::class, 'contactPost'])->name('admin-message-reply');
        Route::get('/messages-delete/{id}',[AdminController::class, 'messageDelete'])->name('admin-messages-delete');
        Route::get('/comment-delete/{id}',[AdminController::class, 'commentDelete'])->name('admin-comment-delete');
        Route::get('/comment-confirm/{id}/{confirm}',[AdminController::class, 'commentConfirm'])->name('admin-comment-confirm');
        Route::get('/admin-settings',[AdminController::class, 'admin_settings'])->name('admin-settings');
        Route::get('/check-email/{email}/{id?}',[AdminController::class, 'check_email'])->name('check-email');
        Route::get('/check-phone/{phone}',[AdminController::class, 'check_phone'])->name('check-phone');
        Route::get('/check-old-pw/{pw}',[AdminController::class, 'check_old_pw'])->name('check-old-pw');
        Route::get('/get-websites/{customerId}',[ContentController::class, 'getWebsites'])->name('content-get-websites');
        Route::get('/get-types/{customerId}/{websiteId}',[ContentController::class, 'getTypes'])->name('get-types');

        Route::group(['prefix'=>'websites' ],function (){
            Route::get('/create', [WebSiteController::class, 'create'])->name('websites.create');
            Route::post('/store', [WebSiteController::class, 'store'])->name('websites.store');
            Route::get('/edit/{id}', [WebSiteController::class, 'edit'])->name('websites.edit');
            Route::post('/update/{id}', [WebSiteController::class, 'update'])->name('websites.update');
            Route::post('/{id}/update-status', [WebSiteController::class, 'updateStatus'])->name('websites.update-status');
            Route::delete('/delete/{id}', [WebSiteController::class, 'destroy'])->name('websites.destroy');
        });
        Route::group(['prefix'=>'content' ],function (){
            Route::get('/list/{type?}/{lang?}',[ContentController::class,'list'])->name('content-list');
            Route::get('/create',[ContentController::class,'create'])->name('content-create');
            Route::get('/load-inner-form/{type_id}/{post_id?}/{lang?}',[ContentController::class,'loadInnerForm'])->name('content-load-inner-form');
            Route::post('/create-update',[ContentController::class,'createUpdatePost'])->name('content-create-update-post');
            Route::get('/count-select/{cat_id}/{type}/{post_id?}',[ContentController::class,'countSelect'])->name('count-select');
            Route::get('/get-count-for-lang',[ContentController::class,'getCountForLang'])->name('get-count-for-lang');
            Route::get('/post-images/{post_id}',[ContentController::class,'getPostImages'])->name('post-images');
            Route::post('/post-images-upload',[ContentController::class,'uploadPostImage'])->name('post-images-upload');
            Route::post('/post-images-update-order',[ContentController::class,'updateImageOrder'])->name('post-images-update-order');
            Route::delete('/post-images-delete/{id}',[ContentController::class,'deletePostImage'])->name('post-images-delete');
            Route::delete('/post-images-delete-all/{postId}',[ContentController::class,'deleteAllPostImages'])->name('post-images-delete-all');
            Route::get('/website-media-library/{website_id}',[ContentController::class,'getWebsiteMediaLibrary'])->name('website-media-library');
            Route::post('/add-media-to-post',[ContentController::class,'addMediaToPost'])->name('add-media-to-post');

            // Post Keywords routes
            Route::get('/post-keywords/{post_id}',[ContentController::class,'getPostKeywords'])->name('post-keywords');
            Route::post('/post-keywords/{post_id}/add',[ContentController::class,'addPostKeywords'])->name('post-keywords-add');
            Route::delete('/post-keywords/{post_id}/{keyword_id}',[ContentController::class,'deletePostKeyword'])->name('post-keywords-delete');


            Route::get('/update/{id}',[ContentController::class,'update'])->name('content-update')->where('id', '[0-9]+');

            Route::get('/delete/{id}',[ContentController::class,'deletePost'])->name('content-delete');
            Route::post('/copy_others',[ContentController::class,'copyOthers'])->name('content-copy-others');
            Route::post('/bring-count/{post_id?}',[ContentController::class,'bringCount'])->name('bring-count');
            Route::get('/change_lang/{id}/{lang}',[ContentController::class,'changeLang'])->name('change-lang');
            Route::get('/empty_field/{id}/{field}',[ContentController::class,'emptyField'])->name('emptyField-content');


        });

        Route::get('/profile',[AdminController::class, 'profile'])->name('profile');
        Route::get('/keywords',[KeywordController::class, 'index'])->name('keywords');

        // Media Library routes
        Route::get('/media-library', [\App\Http\Controllers\MediaLibraryController::class, 'index'])->name('media-library');
        Route::post('/media-library/upload', [\App\Http\Controllers\MediaLibraryController::class, 'uploadMedia'])->name('media-library.upload');
        Route::delete('/media-library/{id}', [\App\Http\Controllers\MediaLibraryController::class, 'deleteMedia'])->name('media-library.delete');
        Route::post('/media-library/delete-multiple', [\App\Http\Controllers\MediaLibraryController::class, 'deleteMultiple'])->name('media-library.delete-multiple');
        Route::get('/product-media/{id}', [\App\Http\Controllers\MediaLibraryController::class, 'showProductMedia'])->name('product-media.show');
        Route::post('/keywords',[KeywordController::class, 'store'])->name('keywords.store');
        Route::get('/keywords/delete/{id}',[KeywordController::class, 'destroy'])->name('keywords.destroy');
        Route::get('/keywords/autocomplete',[KeywordController::class, 'autocomplete'])->name('keywords.autocomplete');
        Route::get('/settings',[AdminController::class, 'settings'])->name('settings');
        Route::post('/profile',[AdminController::class, 'profile_post'])->name('profile-post');
        Route::post('/settings',[AdminController::class, 'settings_post'])->name('settings-post');
        Route::post('/password-post',[AdminController::class, 'password_post'])->name('password-post');

        // Website değiştirme route'u - admin panel için
        Route::post('/change-website',[AdminController::class, 'changeWebsite'])->name('change-website');

        // Customer routes - admin panel için (sudo olmayan adminler için)
        Route::prefix('customers')->as('customers.')->group(function () {
            Route::post('/update/{id}', [\App\Http\Controllers\Admin\CustomerController::class, 'update'])->name('update');
            Route::post('/settings-update/{id}', [\App\Http\Controllers\Admin\CustomerController::class, 'settingsUpdate'])->name('settings-update');
            Route::get('/country-autocomplete', [\App\Http\Controllers\Admin\CustomerController::class, 'countryAutocomplete'])->name('country-autocomplete');
            Route::get('/service-autocomplete', [\App\Http\Controllers\Admin\CustomerController::class, 'serviceAutocomplete'])->name('service-autocomplete');

            // Customer users CRUD routes
            Route::post('/{customerId}/users', [\App\Http\Controllers\Admin\CustomerController::class, 'userStore'])->name('users.store');
            Route::post('/{customerId}/users/{userId}', [\App\Http\Controllers\Admin\CustomerController::class, 'userUpdate'])->name('users.update');
            Route::delete('/{customerId}/users/{userId}', [\App\Http\Controllers\Admin\CustomerController::class, 'userDestroy'])->name('users.destroy');
        });

        Route::get('/',[DashboardController::class, 'index'])->name('dashboard');
     //   Route::get('/test-1',[DashboardController::class, 'test1'])->name('test1');
        Route::post('/logout',[AuthController::class,'logout'])->name('logout');


        Route:: group([
             'prefix' => 'users',
         ],function (){
                 Route::resource('Users', AdminUserController::class)->except(['show']);

                 // Kullanıcı adres yönetimi route'ları
                 Route::get('/{user}/addresses/create', [AdminUserController::class, 'addressForm'])->name('users.addresses.create');
                 Route::get('/{user}/addresses/{addressId}/edit', [AdminUserController::class, 'addressForm'])->name('users.addresses.edit');
                 Route::post('/{user}/addresses', [AdminUserController::class, 'addressStore'])->name('users.addresses.store');
                 Route::delete('/{user}/addresses/{addressId}', [AdminUserController::class, 'addressDelete'])->name('users.addresses.destroy');
                 Route::post('/{user}/addresses/{addressId}/make-primary', [AdminUserController::class, 'addressMakePrimary'])->name('users.addresses.make-primary');
                 Route::get('/{user}/town-select/{cityId}', [AdminUserController::class, 'townSelect'])->name('users.town-select');
                 Route::get('/{user}/district-select/{townId}', [AdminUserController::class, 'districtSelect'])->name('users.district-select');
                Route::get('/{user}/neighborhood-select/{districtId}', [AdminUserController::class, 'neighborhoodSelect'])->name('users.neighborhood-select');
                Route::post('/{user}/send-message', [AdminUserController::class, 'sendMessage'])->name('Users.sendMessage');
                Route::post('/{user}/settings-update', [AdminUserController::class, 'settingsUpdate'])->name('Users.settingsUpdate');
                Route::post('/{user}/keywords-update', [AdminUserController::class, 'keywordsUpdate'])->name('Users.keywordsUpdate');
                Route::post('/{user}/ban-update', [AdminUserController::class, 'banUpdate'])->name('Users.banUpdate');
        });


        Route:: group([
            'prefix' => 'products',
        ],function (){
            // Önce spesifik route'lar (create, edit vb.)
            Route::get('/Products/create', [ProductController::class, 'create'])->name('Products.create');
            Route::get('/Products/{product}/edit/{tab?}', [ProductController::class, 'edit'])->name('Products.edit');
            Route::post('/Products', [ProductController::class, 'store'])->name('Products.store');
            Route::put('/Products/{product}', [ProductController::class, 'update'])->name('Products.update');
            Route::delete('/Products/{product}', [ProductController::class, 'destroy'])->name('Products.destroy');
            // Index route'u en sonda (cat_id optional, product ile çakışmaması için)
            Route::get('/Products/{cat_id?}', [ProductController::class, 'index'])->name('Products.index')->where('cat_id', '[0-9]+');
            Route::post('/update-product-images', [ProductController::class, 'update_product_images'])->name('products.update-product-images');
            Route::get('/delete-product-image/{img_id}', [ProductController::class, 'delete_product_image'])->name('products.delete-product-image');
            Route::get('/show-product-images/{product_id}/{img_id?}/{rank?}', [ProductController::class, 'show_product_images'])->name('products.show-product-images');
            Route::delete('/delete-bid/{bid_id}', [ProductController::class, 'delete_bid'])->name('products.delete-bid');
            Route::get('/get-comment/{comment_id}', [ProductController::class, 'get_comment'])->name('products.get-comment');
            Route::put('/update-comment/{comment_id}', [ProductController::class, 'update_comment'])->name('products.update-comment');
            Route::get('/approve/{product_id}', [ProductController::class, 'approve'])->name('products.approve');
       });

        Route::group(['prefix' => 'categories'], function () {
            Route::get('/create/{type?}/{parent_id?}', [CategoryController::class, 'create'])->name('categories.create')->defaults('type', 'product');
            Route::post('/store', [CategoryController::class, 'store'])->name('categories.store');
            Route::get('/edit/{id}', [CategoryController::class, 'edit'])->name('categories.edit');
            Route::put('/update', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/destroy', [CategoryController::class, 'destroy'])->name('categories.destroy');
            Route::get('/check-slug/{slug}/{type}/{id?}', [CategoryController::class, 'check_slug'])->name('categories.check-slug');
            Route::get('/select-categories/{cat_id}/{type?}/{show?}/{current_rank?}/{current_parent_id?}/{current_category_id?}', [CategoryController::class, 'select_categories'])->name('categories.select-categories');
            Route::get('/show-sub-categories/{cat_id}/{type}', [CategoryController::class, 'show_sub_categories'])->name('categories.show-sub-categories');
            Route::get
            ('/show-category-images/{cat_id}/{img_id?}/{rank?}', [CategoryController::class, 'show_category_images'])->name('categories.show-category-images');
            Route::get('/delete-category-image/{img_id}', [CategoryController::class, 'delete_category_image'])->name('categories.delete-category-image');
            Route::get('/show-image/{type}/{id}', [CategoryController::class, 'show_image'])->name('categories.show-image');
            Route::get('/{type?}', [CategoryController::class, 'index'])->name('categories.index')->defaults('type', 'product');
        });



    });
