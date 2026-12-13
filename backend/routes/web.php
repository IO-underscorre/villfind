<?php

use App\Http\Controllers\Admin\DasboardController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\RatingController;
use App\Http\Controllers\Admin\SponsorshipController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\VillainController;
use App\Http\Controllers\Guest\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [PageController::class, 'index'])->name('home');

// auth.session ends a session when the password changes elsewhere (reset or change
// on another device); the session that changes it stays logged in
Route::middleware(['auth', 'auth.session', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DasboardController::class, 'index'])->name('home');
    Route::resource('villains', VillainController::class)->except(['show']);
    Route::resource('ratings', RatingController::class)->only(['index', 'show']);
    Route::resource('messages', MessageController::class)->only(['index', 'show', 'destroy']);
    Route::resource('sponsorship', SponsorshipController::class)->only(['index']);
    Route::resource('statistic', StatisticsController::class)->only(['index']);

    // Sponsorships are recorded only by a successful checkout
    Route::get('checkout/{sponsorship}', [PaymentController::class, 'showCheckout'])->name('checkout.show');
    Route::post('checkout', [PaymentController::class, 'checkout'])->middleware('throttle:payments')->name('checkout.process');
    Route::post('reset-session', [SponsorshipController::class, 'resetSession'])->name('session.reset');
});

Route::middleware(['auth', 'auth.session'])->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::delete('/pending-email', [ProfileController::class, 'cancelEmailChange'])->name('email.cancel');

    // These ask for the password: the rate limit stops guessing it, and
    // floods of confirmation emails
    Route::middleware('throttle:6,1')->group(function () {
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/auth.php';
