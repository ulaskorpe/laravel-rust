<?php
use Illuminate\Support\Facades\Route;   

use App\Http\Controllers\ProductController;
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
                Route::get('/get-websites/{customerId}', [ProductController::class, 'getWebsitesByCustomer'])->name('products.get-websites');
                Route::get('/delete-youtube-video/{product_id}', [ProductController::class, 'delete_youtube_video'])->name('products.delete-youtube-video');
                Route::delete('/delete-all-images/{productId}', [ProductController::class, 'delete_all_product_images'])->name('products.delete-all-images');
                Route::get('/website-product-media-library/{website_id}', [ProductController::class, 'getWebsiteProductMediaLibrary'])->name('website-product-media-library');
                Route::post('/add-media-to-product', [ProductController::class, 'add_media_to_product'])->name('add-media-to-product');
            });