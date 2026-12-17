<?php
        Route::group(['prefix'=>'content' ],function (){
            Route::get('/update/{id}',[ContentController::class,'update'])->name('content-update')->where('id', '[0-9]+');
            Route::get('/list/{type}/{lang?}',[ContentController::class,'list'])->name('content-list');
            Route::get('/create', [ContentController::class, 'create'])->name('content.create');
            Route::post('/create-update',[ContentController::class,'createUpdatePost'])->name('content-create-update-post');
            Route::get('/count-select/{cat_id}/{type}/{post_id?}',[ContentController::class,'countSelect'])->name('count-select');

            Route::get('/get-websites/{customer_id}',[ContentController::class,'getWebsites'])->name('get-websites');
            Route::get('/select-type/{customer_id}/{website_id}',[ContentController::class,'selectType'])->name('type-select');
            Route::get('/type-fields/{type_id}',[ContentController::class,'typeFields'])->name('type-fields');
            Route::get('/get-count-for-lang',[ContentController::class,'getCountForLang'])->name('get-count-for-lang');
            Route::get('/post-images/{post_id}',[ContentController::class,'getPostImages'])->name('post-images');
            Route::post('/post-images-upload',[ContentController::class,'uploadPostImage'])->name('post-images-upload');
            Route::post('/post-images-update-order',[ContentController::class,'updateImageOrder'])->name('post-images-update-order');
            Route::delete('/post-images-delete/{id}',[ContentController::class,'deletePostImage'])->name('post-images-delete');
            Route::delete('/post-images-delete-all/{postId}',[ContentController::class,'deleteAllPostImages'])->name('post-images-delete-all');
            Route::get('/website-media-library/{website_id}',[ContentController::class,'getWebsiteMediaLibrary'])->name('website-media-library');

            Route::get('/delete/{id}',[ContentController::class,'deletePost'])->name('content-delete');
            Route::post('/copy_others',[ContentController::class,'copyOthers'])->name('content-copy-others');
            Route::post('/bring-count/{post_id?}',[ContentController::class,'bringCount'])->name('bring-count');
            Route::get('/change_lang/{id}/{lang}',[ContentController::class,'changeLang'])->name('change-lang');
            Route::get('/empty_field/{id}/{field}',[ContentController::class,'emptyField'])->name('emptyField-content');

        });