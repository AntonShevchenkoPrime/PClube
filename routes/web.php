<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BookingCartController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ClubOperationsController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HallsController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\MemberCabinetController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\StaffInviteController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'login')->name('login');

    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/login/email', [AccountController::class, 'start'])->block(75)->name('account.start');
        Route::post('/login/resend', [AccountController::class, 'resend'])->block(75)->name('account.resend');
        Route::post('/login/code', [AccountController::class, 'verify'])->block()->name('account.verify');
        Route::post('/login/password', [AccountController::class, 'password'])->block()->name('account.password');
        Route::post('/login/setup', [AccountController::class, 'setup'])->block()->name('account.setup');
        foreach (['google', 'mailru'] as $provider) {
            Route::get("/login/{$provider}", [AccountController::class, 'oauth'])
                ->defaults('provider', $provider)->block()->name("account.{$provider}");
            Route::get("/login/{$provider}/callback", [AccountController::class, 'oauthCallback'])
                ->defaults('provider', $provider)->block(30)->name("account.{$provider}.callback");
        }
    });
});

Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth')->name('account.logout');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/start', function () {
    return view('start');
})->name('start');

Route::get('/halls', HallsController::class)->name('halls');

Route::get('/cart', [BookingCartController::class, 'show'])->name('cart');
Route::get('/booking', [BookingController::class, 'select'])->name('booking');

Route::middleware('auth')->group(function () {
    Route::get('/booking/checkout', [BookingController::class, 'create'])->name('booking.checkout');
    Route::post('/booking', [BookingController::class, 'store'])->block()->name('booking.store');
    Route::post('/cart/seat', [BookingCartController::class, 'store'])->block()->name('cart.seat.store');
    Route::delete('/cart/seat', [BookingCartController::class, 'removeSeat'])->block()->name('cart.seat.destroy');
    Route::patch('/cart/bundle', [BookingCartController::class, 'bundle'])->block()->name('cart.bundle');
});

Route::middleware(['auth', 'can:manage-club'])->prefix('management/bookings')->name('management.bookings.')->group(function () {
    Route::get('/create', [BookingController::class, 'staffCreate'])->name('create');
    Route::view('/notifications', 'components.staff-booking-widget')->name('notifications');
    Route::post('/', [BookingController::class, 'staffStore'])->name('store');
    Route::get('/{booking}/edit', [BookingController::class, 'staffEdit'])->name('edit');
    Route::patch('/{booking}/cancel', [BookingController::class, 'cancel'])->name('cancel');
    Route::patch('/{booking}/confirm', [BookingController::class, 'confirm'])->name('confirm');
    Route::patch('/{booking}', [BookingController::class, 'staffUpdate'])->name('update');
});

Route::get('/games', [GameController::class, 'catalog'])->name('games');

Route::get('/management', ManagementController::class)
    ->middleware(['auth', 'can:manage-club'])->name('management');

Route::middleware(['auth', 'can:manage-club'])->prefix('management')->name('management.')->group(function () {
    Route::post('/staff/invite', [StaffInviteController::class, 'store'])->name('staff.invite');
    Route::get('/staff/{user}/avatar', [ProfilePhotoController::class, 'staffPhoto'])->name('staff.avatar');
    Route::post('/shifts', [ClubOperationsController::class, 'open'])->name('shifts.open');
    Route::patch('/shifts/{shift}/close', [ClubOperationsController::class, 'close'])->name('shifts.close');
    Route::post('/funds', [ClubOperationsController::class, 'topUp'])->name('funds.top-up');
});

Route::patch('/management/games/{game}/visibility', [GameController::class, 'visibility'])
    ->middleware(['auth', 'can:manage-club'])->name('management.games.visibility');

Route::resource('management/games', GameController::class)->except('show')->middleware(['auth', 'can:manage-club'])->names([
    'index' => 'management.games.index',
    'create' => 'management.games.create',
    'store' => 'management.games.store',
    'edit' => 'management.games.edit',
    'update' => 'management.games.update',
    'destroy' => 'management.games.destroy',
]);

Route::middleware('auth')->group(function () {
    Route::get('/cabinet', [MemberCabinetController::class, 'show'])->name('cabinet');
    Route::post('/cabinet/email', [MemberCabinetController::class, 'requestEmailChange'])->name('cabinet.email.request');
    Route::match(['get', 'post'], '/cabinet/email/confirm', [MemberCabinetController::class, 'confirmEmailChange'])
        ->middleware('signed')->name('cabinet.email.confirm');
    Route::patch('/cabinet/profile', [MemberCabinetController::class, 'update'])->name('cabinet.profile.update');
    Route::delete('/cabinet/notifications/{notification}', [MemberCabinetController::class, 'deleteNotification'])->name('cabinet.notifications.destroy');
    Route::get('/management/users/{user}/notifications', [MemberCabinetController::class, 'moderate'])->name('management.member-notifications');
    Route::get('/cabinet/avatar', [ProfilePhotoController::class, 'show'])->name('cabinet.avatar.show');
    Route::post('/cabinet/avatar', [ProfilePhotoController::class, 'update'])->name('cabinet.avatar.update');
});

// Route::get('/games_libraries',
//     [App\Http\Controllers\GamesLibraryController::class, 'index'])
//     ->name('games_libraries.php');
