<?php

use App\Http\Controllers\Auth\ConfirmationEmailController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\MyTicketsController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\RegistrationPaymentController;
use App\Http\Controllers\RegistrationPaymentMethodController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'eventDate' => now('Asia/Jakarta'),
    ]);
})->name('home');

Route::view('/live', 'live')->name('live');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
    Route::post('/email/confirmation', [ConfirmationEmailController::class, 'store'])->middleware('throttle:3,1')->name('confirmation.resend');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/tiket-saya', MyTicketsController::class)->name('my-tickets');
    Route::post('/registrations', [RegistrationController::class, 'store'])->name('registrations.store');
});

Route::middleware('signed')->group(function () {
    Route::get('/registrations/{registration}/payment', [RegistrationPaymentController::class, 'show'])->name('registrations.payment.show');
    Route::post('/registrations/{registration}/payment', [RegistrationPaymentController::class, 'store'])->name('registrations.payment.store');
    Route::put('/registrations/{registration}/payment-method', [RegistrationPaymentMethodController::class, 'update'])->name('registrations.payment-method.update');
});
