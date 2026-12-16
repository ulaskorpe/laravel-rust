<?php

// use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\Admin\CustomerController;

// Route::prefix('customers')->as('customers.')->group(function () {
//     Route::post('/update/{id}', [CustomerController::class, 'update'])->name('update');
//     Route::post('/settings-update/{id}', [CustomerController::class, 'settingsUpdate'])->name('settings-update');
//     Route::get('/country-autocomplete', [CustomerController::class, 'countryAutocomplete'])->name('country-autocomplete');
//     Route::get('/service-autocomplete', [CustomerController::class, 'serviceAutocomplete'])->name('service-autocomplete');

//     // Customer users CRUD routes
//     Route::post('/{customerId}/users', [\App\Http\Controllers\Admin\CustomerController::class, 'userStore'])->name('users.store');
//     Route::post('/{customerId}/users/{userId}', [\App\Http\Controllers\Admin\CustomerController::class, 'userUpdate'])->name('users.update');
//     Route::delete('/{customerId}/users/{userId}', [\App\Http\Controllers\Admin\CustomerController::class, 'userDestroy'])->name('users.destroy');
// });