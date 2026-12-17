<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\CustomerMenuController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Admin\TypeController as AdminTypeController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\KeywordController as AdminKeywordController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\InboxController;

    // Auth routes (middleware dışında)
    Route::get('/remember-me',[AuthController::class, 'remember_me'])->name('remember-me');
    Route::post('/login-post',[AuthController::class,'login_post'])->name('admin-login-post');
    Route::get('/admin-login',[AuthController::class,'login'])->name('admin-login');
    Route::get('/change-language/{locale}',[AuthController::class,'changeLanguage'])->name('admin-change-language');
    Route::get('/captcha/{image}',[AuthController::class,'captchaImage'])->name('captcha-image');
    Route::get('/refresh-captcha',[AuthController::class,'refreshCaptcha'])->name('refresh-captcha');

    // Sudo işlemleri - sadece role_id = 1 olan kullanıcılar erişebilir
    Route::group([
        'middleware' => ['auth:admin','checkAdmin'],
    ], function () {
            // Content Types işlemleri
            Route::prefix('sudo')->as('sudo.')->group(function () {
                Route::resource('types', AdminTypeController::class)->except(['show']);
                Route::post('types/get-max-count', [AdminTypeController::class, 'getMaxCount'])->name('types.get-max-count');
            });

            Route::post('/change-customer',[AdminController::class, 'changeCustomer'])->name('change-customer');
            Route::post('/change-website',[AdminController::class, 'changeWebsite'])->name('change-website');
            Route::get('/get-website/{customer_id}',[AdminController::class, 'getWebSites'])
            ->name('get-websites');
            Route::get('/get-websites-for-type/{customerId}',[AdminTypeController::class, 'getWebsitesForType'])->name('get-websites-for-type');
            Route::get('/get-menu-count/{customer_id}/{website_id}',[AdminController::class, 'getMenuCount'])
            ->name('get-menu-count');
            // Customer Menu yönetimi işlemleri
            Route::prefix('customer-menus')->as('customer-menus.')->group(function () {
                Route::get('/', [CustomerMenuController::class, 'index'])->name('index');
                Route::get('/create', [CustomerMenuController::class, 'create'])->name('create');
                Route::post('/store', [CustomerMenuController::class, 'store'])->name('store');
                Route::get('/edit/{id}', [CustomerMenuController::class, 'edit'])->name('edit');
                Route::post('/update/{id}', [CustomerMenuController::class, 'update'])->name('update');
                Route::delete('/delete/{id}', [CustomerMenuController::class, 'destroy'])->name('destroy');
            });

            // Müşteri yönetimi işlemleri
            Route::prefix('customers')->as('customers.')->group(function () {
                Route::get('/', [CustomerController::class, 'index'])->name('index');
                Route::get('/create', [CustomerController::class, 'create'])->name('create');
                Route::post('/store', [CustomerController::class, 'store'])->name('store');
                Route::get('/edit/{id}', [CustomerController::class, 'edit'])->name('edit');
                Route::post('/update/{id}', [CustomerController::class, 'update'])->name('update');
                Route::post('/settings-update/{id}', [CustomerController::class, 'settingsUpdate'])->name('settings-update');
                Route::delete('/delete/{id}', [CustomerController::class, 'destroy'])->name('destroy');
                Route::get('/country-autocomplete', [CustomerController::class, 'countryAutocomplete'])->name('country-autocomplete');
                Route::get('/service-autocomplete', [CustomerController::class, 'serviceAutocomplete'])->name('service-autocomplete');

                // Customer users CRUD
                Route::get('/{customerId}/users', [CustomerController::class, 'usersIndex'])->name('users.index');
                Route::post('/{customerId}/users', [CustomerController::class, 'userStore'])->name('users.store');
                Route::post('/{customerId}/users/{userId}', [CustomerController::class, 'userUpdate'])->name('users.update');
                Route::delete('/{customerId}/users/{userId}', [CustomerController::class, 'userDestroy'])->name('users.destroy');
            });

            Route::group(['prefix' => 'categories'], function () {
                Route::get('/create/{parent_id?}', [CategoryController::class, 'create'])->name('categories.create');
                Route::post('/store', [CategoryController::class, 'store'])->name('categories.store');
                Route::get('/edit/{id}', [CategoryController::class, 'edit'])->name('categories.edit');
                Route::put('/update', [CategoryController::class, 'update'])->name('categories.update');
                Route::delete('/destroy', [CategoryController::class, 'destroy'])->name('categories.destroy');
                Route::get('/check-slug/{slug}/{id?}/{customer_id?}/{website_id?}', [CategoryController::class, 'check_slug'])->name('categories.check-slug');
                Route::get('/select-categories/{cat_id}/{show?}/{current_rank?}/{current_parent_id?}/{current_category_id?}', [CategoryController::class, 'select_categories'])->name('categories.select-categories');
                Route::get('/check-has-children/{category_id}', [CategoryController::class, 'checkHasChildren'])->name('categories.check-has-children');
                Route::get('/show-sub-categories/{cat_id}', [CategoryController::class, 'show_sub_categories'])->name('categories.show-sub-categories');
                Route::get
                ('/show-category-images/{cat_id}/{img_id?}/{rank?}', [CategoryController::class, 'show_category_images'])->name('categories.show-category-images');
                Route::get('/delete-category-image/{img_id}', [CategoryController::class, 'delete_category_image'])->name('categories.delete-category-image');
                Route::get('/show-image/{type}/{id}', [CategoryController::class, 'show_image'])->name('categories.show-image');
                Route::get('/get-count-for-category', [CategoryController::class, 'getCountForCategory'])->name('categories.get-count-for-category');
                Route::get('/', [CategoryController::class, 'index'])->name('categories.index');
            });

            // Web sitesi yönetimi işlemleri
            Route::prefix('websites')->as('websites.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\WebSiteController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Admin\WebSiteController::class, 'create'])->name('create');
                Route::post('/store', [\App\Http\Controllers\Admin\WebSiteController::class, 'store'])->name('store');
                Route::get('/edit/{id}', [\App\Http\Controllers\Admin\WebSiteController::class, 'edit'])->name('edit');
                Route::post('/update/{id}', [\App\Http\Controllers\Admin\WebSiteController::class, 'update'])->name('update');
                Route::post('/{id}/update-status', [\App\Http\Controllers\Admin\WebSiteController::class, 'updateStatus'])->name('update-status');
                Route::delete('/delete/{id}', [\App\Http\Controllers\Admin\WebSiteController::class, 'destroy'])->name('destroy');
                Route::get('/customer-autocomplete', [\App\Http\Controllers\Admin\WebSiteController::class, 'customerAutocomplete'])->name('customer-autocomplete');
                Route::get('/template-autocomplete', [\App\Http\Controllers\Admin\WebSiteController::class, 'templateAutocomplete'])->name('template-autocomplete');
            });

            // Servis yönetimi işlemleri
            Route::prefix('services')->as('services.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\ServiceController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Admin\ServiceController::class, 'create'])->name('create');
                Route::post('/store', [\App\Http\Controllers\Admin\ServiceController::class, 'store'])->name('store');
                Route::get('/edit/{id}', [\App\Http\Controllers\Admin\ServiceController::class, 'edit'])->name('edit');
                Route::post('/update/{id}', [\App\Http\Controllers\Admin\ServiceController::class, 'update'])->name('update');
                Route::delete('/delete/{id}', [\App\Http\Controllers\Admin\ServiceController::class, 'destroy'])->name('destroy');
            });

            // Template yönetimi işlemleri (ContentController kullanarak)
            Route::prefix('templates')->as('templates.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\TemplateController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Admin\TemplateController::class, 'create'])->name('create');
                Route::get('/edit/{id}', [\App\Http\Controllers\Admin\TemplateController::class, 'edit'])->name('edit');
                // Store ve update işlemleri için ContentController route'larını kullan
                Route::post('/store', [ContentController::class, 'createUpdatePost'])->name('store');
                Route::post('/update', [ContentController::class, 'createUpdatePost'])->name('update');
                Route::get('/delete/{id}', [ContentController::class, 'deletePost'])->name('destroy');
            });
            Route::prefix('admins')->as('sudo.')->group(function () {
                Route::get('/list', [AdminController::class, 'adminList'])->name('admin-list');
                Route::get('/admin-create', [AdminController::class, 'adminCreate'])->name('admin-create');
                Route::get('/admin-edit/{admin}', [AdminController::class, 'adminEdit'])->name('admin-edit');
                Route::post('/admin-post', [AdminController::class, 'adminPost'])->name('admin-post');
                Route::post('/admin-info-update/{admin}', [AdminController::class, 'adminInfoUpdate'])->name('admin-info-update');
                Route::post('/admin-ban-update/{admin}', [AdminController::class, 'adminBanUpdate'])->name('admin-ban-update');
                Route::post('/admin-send-message/{admin}', [AdminController::class, 'adminSendMessage'])->name('admin-send-message');
                Route::delete('/admin-delete/{admin}', [AdminController::class, 'adminDelete'])->name('admin-delete');
            });

            // Keywords yönetimi işlemleri
            Route::prefix('keywords')->as('keywords.')->group(function () {
                Route::get('/', [KeywordController::class, 'index'])->name('index');
                Route::post('/store', [KeywordController::class, 'store'])->name('store');
                Route::delete('/delete/{id}', [KeywordController::class, 'destroy'])->name('destroy');
                Route::post('/toggle-approved/{id}', [KeywordController::class, 'toggleApproved'])->name('toggle-approved');
                Route::get('/autocomplete', [AdminKeywordController::class, 'autocomplete'])->name('autocomplete');
            });

            // Customer settings
            Route::get('/customer-settings',[AdminCustomerController::class, 'customerSettings'])
                ->name('customer-settings');
            Route::post('/customer-settings-post',[AdminCustomerController::class, 'customerSettingsPost'])
                ->name('customer-settings-post');

            // Notifications ve Messages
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

            // Newsletter ve Messages
            Route::get('/newsletter',[AdminController::class, 'newsletter'])->name('newsletter-list');
            Route::get('/newsletter-delete/{id}',[AdminController::class, 'newsletterDelete'])->name('admin-newsletter-delete');
            Route::get('/message-view/{id}',[AdminController::class, 'messageDetail'])->name('admin-messages-detail');
            Route::post('/message-reply',[AdminController::class, 'contactPost'])->name('admin-message-reply');
            Route::get('/messages-delete/{id}',[AdminController::class, 'messageDelete'])->name('admin-messages-delete');
            Route::get('/comment-delete/{id}',[AdminController::class, 'commentDelete'])->name('admin-comment-delete');
            Route::get('/comment-confirm/{id}/{confirm}',[AdminController::class, 'commentConfirm'])->name('admin-comment-confirm');

            // Admin settings ve check routes
            Route::get('/admin-settings',[AdminController::class, 'admin_settings'])->name('admin-settings');
            Route::get('/check-email/{email}/{id?}',[AdminController::class, 'check_email'])->name('check-email');
            Route::get('/check-phone/{phone}',[AdminController::class, 'check_phone'])->name('check-phone');
            Route::get('/check-old-pw/{pw}',[AdminController::class, 'check_old_pw'])->name('check-old-pw');
            Route::get('/get-websites/{customerId}',[ContentController::class, 'getWebsites'])->name('content-get-websites');
            Route::get('/get-types/{customerId}/{websiteId}',[ContentController::class, 'getTypes'])->name('get-types');

            // Content routes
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

            // Profile, Settings
            Route::get('/profile',[AdminController::class, 'profile'])->name('profile');
            Route::get('/settings',[AdminController::class, 'settings'])->name('settings');
            Route::get('/inbox',[InboxController::class, 'inbox'])->name('user-inbox');
            Route::post('/profile',[AdminController::class, 'profile_post'])->name('profile-post');
            Route::post('/settings',[AdminController::class, 'settings_post'])->name('settings-post');
            Route::post('/password-post',[AdminController::class, 'password_post'])->name('password-post');

            // Website değiştirme route'u
            Route::post('/change-website',[AdminController::class, 'changeWebsite'])->name('change-website');

            // Customer routes
            Route::prefix('customers')->as('customers.')->group(function () {
                Route::post('/update/{id}', [CustomerController::class, 'update'])->name('update');
                Route::post('/settings-update/{id}', [CustomerController::class, 'settingsUpdate'])->name('settings-update');
                Route::get('/country-autocomplete', [CustomerController::class, 'countryAutocomplete'])->name('country-autocomplete');
                Route::get('/service-autocomplete', [CustomerController::class, 'serviceAutocomplete'])->name('service-autocomplete');
            });

            // Dashboard ve Logout
            Route::get('/',[DashboardController::class, 'index'])->name('dashboard');
            Route::post('/logout',[AuthController::class,'logout'])->name('logout');

            // Users routes
            Route::group([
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

            // Products routes
            Route::group([
                'prefix' => 'products',
            ],function (){
                // Index route'u en başta (cat_id optional)
                Route::get('/', [ProductController::class, 'index'])->name('Products.index');
                Route::get('/Products/{cat_id?}', [ProductController::class, 'index'])->name('Products.index.cat')->where('cat_id', '[0-9]+');
                // Create route
                Route::get('/Products/create', [ProductController::class, 'create'])->name('Products.create');
                // Edit route
                Route::get('/Products/{product}/edit/{tab?}', [ProductController::class, 'edit'])->name('Products.edit');
                // Store ve update route'ları
                Route::post('/Products', [ProductController::class, 'store'])->name('Products.store');
                Route::put('/Products/{product}', [ProductController::class, 'update'])->name('Products.update');
                Route::delete('/Products/{product}', [ProductController::class, 'destroy'])->name('Products.destroy');
                Route::post('/Products/delete', [ProductController::class, 'destroy'])->name('Products.destroy.post');
                // Diğer route'lar
                Route::post('/update-product-images', [ProductController::class, 'update_product_images'])->name('products.update-product-images');
                Route::get('/delete-product-image/{img_id}', [ProductController::class, 'delete_product_image'])->name('products.delete-product-image');
                Route::get('/show-product-images/{product_id}/{img_id?}/{rank?}', [ProductController::class, 'show_product_images'])->name('products.show-product-images');
                Route::delete('/delete-bid/{bid_id}', [ProductController::class, 'delete_bid'])->name('products.delete-bid');
                Route::get('/get-comment/{comment_id}', [ProductController::class, 'get_comment'])->name('products.get-comment');
                Route::put('/update-comment/{comment_id}', [ProductController::class, 'update_comment'])->name('products.update-comment');
                Route::get('/approve/{product_id}', [ProductController::class, 'approve'])->name('products.approve');
                Route::get('/get-count/{category_id}', [ProductController::class, 'getCount'])->name('products.get-count');
                Route::get('/get-category-children/{category_id}', [ProductController::class, 'getCategoryChildren'])->name('products.get-category-children');
            });
        });


