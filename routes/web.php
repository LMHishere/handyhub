<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Provider;
use App\Http\Controllers\ProviderController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

Route::controller(ProviderController::class)->group(function () {
    Route::get('/providers/{provider}', 'show')->name('providers.show');
    Route::get('/providers/{provider}/slots', 'slots')->name('providers.slots');
});

Route::middleware('guest')->group(function () {
    Route::controller(AuthenticatedSessionController::class)->group(function () {
        Route::get('/login', 'create')->name('login');
        Route::post('/login', 'store');
    });

    Route::controller(RegisteredUserController::class)->group(function () {
        Route::get('/register', 'create')->name('register');
        Route::post('/register', 'store');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::controller(AccountController::class)->group(function () {
        Route::put('/account/profile', 'updateProfile')->name('account.profile');
        Route::put('/account/password', 'updatePassword')->name('account.password');
    });

    Route::post('/bookings', [BookingController::class, 'store'])->middleware('role:customer')->name('bookings.store');

    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/', Customer\DashboardController::class)->name('dashboard');
        Route::get('/account', Customer\AccountController::class)->name('account');

        Route::controller(Customer\BookingController::class)->group(function () {
            Route::get('/bookings', 'index')->name('bookings.index');
            Route::patch('/bookings/{booking}/cancel', 'cancel')->name('bookings.cancel');
        });

        Route::controller(Customer\ReviewController::class)->group(function () {
            Route::get('/reviews', 'index')->name('reviews.index');
            Route::get('/bookings/{booking}/review', 'create')->name('reviews.create');
            Route::post('/bookings/{booking}/review', 'store')->name('reviews.store');
            Route::get('/reviews/{review}/edit', 'edit')->name('reviews.edit');
            Route::put('/reviews/{review}', 'update')->name('reviews.update');
            Route::delete('/reviews/{review}', 'destroy')->name('reviews.destroy');
        });
    });

    Route::middleware('role:provider')->prefix('provider')->name('provider.')->group(function () {
        Route::get('/', Provider\DashboardController::class)->name('dashboard');
        Route::get('/account', Provider\AccountController::class)->name('account');

        Route::controller(Provider\BookingController::class)->group(function () {
            Route::get('/bookings', 'index')->name('bookings.index');
            Route::patch('/bookings/{booking}', 'update')->name('bookings.update');
        });

        Route::patch('/services/{service}/toggle', [Provider\ServiceController::class, 'toggle'])->name('services.toggle');
        Route::resource('services', Provider\ServiceController::class)->except('show');

        Route::controller(Provider\ProfileController::class)->group(function () {
            Route::get('/profile', 'edit')->name('profile.edit');
            Route::put('/profile', 'update')->name('profile.update');
            Route::post('/profile/avatar', 'updateAvatar')->name('profile.avatar.update');
            Route::delete('/profile/avatar', 'destroyAvatar')->name('profile.avatar.destroy');
        });

        Route::controller(Provider\GalleryController::class)->group(function () {
            Route::post('/profile/gallery', 'store')->name('gallery.store');
            Route::delete('/profile/gallery/{index}', 'destroy')->whereNumber('index')->name('gallery.destroy');
        });

        Route::controller(Provider\AvailabilityController::class)->group(function () {
            Route::get('/availability', 'edit')->name('availability.edit');
            Route::put('/availability', 'update')->name('availability.update');
            Route::post('/availability/blocked', 'block')->name('availability.block');
            Route::delete('/availability/blocked/{date}', 'unblock')
                ->where('date', '\d{4}-\d{2}-\d{2}')
                ->name('availability.unblock');
        });

        Route::controller(Provider\ReviewController::class)->group(function () {
            Route::get('/reviews', 'index')->name('reviews.index');
            Route::put('/reviews/{review}/reply', 'reply')->name('reviews.reply');
            Route::delete('/reviews/{review}/reply', 'destroyReply')->name('reviews.reply.destroy');
            Route::post('/reviews/{review}/flag', 'flag')->name('reviews.flag');
        });
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/account', Admin\AccountController::class)->name('account');

        Route::controller(Admin\ReportController::class)->group(function () {
            Route::get('/', 'index')->name('dashboard');
            Route::get('/reports/bookings.csv', 'export')->name('reports.export');
        });

        Route::patch('/users/{user}/status', [Admin\UserController::class, 'toggleStatus'])->name('users.status');
        Route::resource('users', Admin\UserController::class)->except('show');

        Route::resource('categories', Admin\CategoryController::class)->except('show');

        Route::controller(Admin\ProviderController::class)->group(function () {
            Route::get('/providers', 'index')->name('providers.index');
            Route::patch('/providers/{provider}/approval', 'updateApproval')->name('providers.approval');
        });

        Route::controller(Admin\ServiceController::class)->group(function () {
            Route::patch('/services/{service}/toggle', 'toggle')->name('services.toggle');
            Route::delete('/services/{service}', 'destroy')->name('services.destroy');
        });

        Route::controller(Admin\BookingController::class)->group(function () {
            Route::get('/bookings', 'index')->name('bookings.index');
            Route::get('/bookings/{booking}', 'show')->name('bookings.show');
            Route::patch('/bookings/{booking}/status', 'updateStatus')->name('bookings.status');
            Route::delete('/bookings/{booking}', 'destroy')->name('bookings.destroy');
        });

        Route::controller(Admin\ReviewController::class)->group(function () {
            Route::get('/reviews', 'index')->name('reviews.index');
            Route::patch('/reviews/{review}/visibility', 'toggleHidden')->name('reviews.visibility');
            Route::patch('/reviews/{review}/dismiss', 'dismissReport')->name('reviews.dismiss');
            Route::delete('/reviews/{review}', 'destroy')->name('reviews.destroy');
        });
    });
});
