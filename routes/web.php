<?php

use App\Http\Controllers\FormController;
use App\Http\Controllers\SupabaseAuthController;
use App\Http\Controllers\UserRatingController;
use Illuminate\Support\Facades\Route;

Route::post('/registrations', [FormController::class, 'store'])->name('registrations.store');

Route::get('/', [UserRatingController::class, 'index'])->name('home');
Route::get('/reviews/list', [UserRatingController::class, 'list'])->name('reviews.list');
Route::get('/reviews/account', [UserRatingController::class, 'account'])->name('reviews.account');
Route::post('/reviews', [UserRatingController::class, 'store'])->name('reviews.store');
Route::delete('/reviews', [UserRatingController::class, 'destroy'])->name('reviews.destroy');

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/auth/register', [SupabaseAuthController::class, 'register'])->name('auth.register');
    Route::post('/auth/login', [SupabaseAuthController::class, 'login'])->name('auth.login');
});
Route::post('/auth/logout', [SupabaseAuthController::class, 'logout'])->name('auth.logout');
