<?php

use App\Http\Controllers\Auth\GoogleWebAuthController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    Volt::route('register', 'pages.auth.register')
        ->name('register');

    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');

    Route::get('auth/google', [GoogleWebAuthController::class, 'show'])
        ->defaults('purpose', 'login')->block()->name('auth.google');
    Route::post('auth/google', [GoogleWebAuthController::class, 'complete'])
        ->defaults('purpose', 'login')->middleware('throttle:12,1')->block()->name('auth.google.login.complete');
});

Route::middleware('auth')->group(function () {
    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');

    Route::get('profile/google/link', [GoogleWebAuthController::class, 'show'])
        ->defaults('purpose', 'link')->middleware('password.confirm')->block()->name('auth.google.link');
    Route::post('profile/google/link', [GoogleWebAuthController::class, 'complete'])
        ->defaults('purpose', 'link')->middleware(['password.confirm', 'throttle:12,1'])->block()->name('auth.google.link.complete');

    Route::get('profile/google/delete', [GoogleWebAuthController::class, 'show'])
        ->defaults('purpose', 'delete')->block()->name('auth.google.delete');
    Route::post('profile/google/delete', [GoogleWebAuthController::class, 'complete'])
        ->defaults('purpose', 'delete')->middleware('throttle:12,1')->block()->name('auth.google.delete.complete');
});
