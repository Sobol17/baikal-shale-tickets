<?php

use App\Http\Controllers\Public\GuestController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Middleware\GuestSession;
use Illuminate\Support\Facades\Route;

Route::prefix('guest')->name('guest.')->controller(GuestController::class)->group(function () {
    Route::get('login', [HomeController::class, '__invoke'])->name('login');
    Route::post('code', 'sendCode')->middleware('throttle:6,10')->block()->name('code');
    Route::post('verify', 'verify')->middleware('throttle:12,10')->block()->name('verify');
    Route::view('received', 'guest.received')->name('received');
    Route::middleware(GuestSession::class)->group(function () {
        Route::view('menu', 'guest.menu')->name('menu');
        Route::get('bookings', 'index')->name('bookings');
        Route::get('profile', 'profile')->name('profile');
        Route::post('profile', 'updateProfile')->name('profile.update');
        Route::post('logout', 'logout')->name('logout');
        Route::get('stay/{stay}', 'stay')->name('stay');
        Route::post('stay/{stay}', 'decide')->name('decide');
        Route::post('bookings/{booking:uuid}/pay', 'pay')->name('pay');
    });
});
