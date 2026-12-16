<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController as AdminUserController;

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