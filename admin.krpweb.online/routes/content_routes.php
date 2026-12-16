<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContentController;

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
    Route::post('/post-images-purge-if-missing/{id}',[ContentController::class,'purgePostImageIfMissing'])->name('post-images-purge-if-missing');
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