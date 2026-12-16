<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;


  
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