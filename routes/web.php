<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ExperienceApplicationController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LotteryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationFormController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TripWishController;
use App\Http\Controllers\UserFollowController;
use App\Models\TripWish;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        $wishes = TripWish::query()
            ->with(['user', 'users'])
            ->withCount('users')
            ->where(function ($query) {
                $query->whereNull('wished_date')
                    ->orWhereDate('wished_date', '>=', today());
            })
            ->orderByRaw('wished_date is null')
            ->orderBy('wished_date')
            ->latest()
            ->take(4)
            ->get();

        return view('welcome-simple', compact('wishes'));
    }

    return redirect()->route('lotteries.yushan');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/registrations/{type}/{id}', [RegistrationFormController::class, 'show'])->whereIn('type', ['wish', 'trip'])->whereNumber('id')->name('registrations.show');
    Route::post('/registrations/{type}/{id}', [RegistrationFormController::class, 'store'])->whereIn('type', ['wish', 'trip'])->whereNumber('id')->name('registrations.store');
    Route::get('/lotteries/yushan', [LotteryController::class, 'yushan'])->name('lotteries.yushan');

    Route::post('/trip-wishes', [TripWishController::class, 'store'])->name('trip-wishes.store');
    Route::post('/trip-wishes/{tripWish}/join', [TripWishController::class, 'join'])->name('trip-wishes.join');

    Route::post('/users/{user}/follow', [UserFollowController::class, 'follow'])->name('users.follow');
    Route::delete('/users/{user}/follow', [UserFollowController::class, 'unfollow'])->name('users.unfollow');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/show', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/member-center', function () {
        return view('profile.member-center');
    })->name('member-center');

    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
    Route::post('/trips/{trip}/join', [TripController::class, 'join'])->name('trips.join');
    Route::get('/trips/create', [TripController::class, 'create'])->name('trips.create');
    Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/trips', [AdminRegistrationController::class, 'index'])->name('trips.index');
    Route::get('/registrations/{type}/{id}', [AdminRegistrationController::class, 'show'])->whereIn('type', ['wish', 'trip'])->whereNumber('id')->name('registrations.show');
    Route::get('/registrations/{type}/{id}/export', [AdminRegistrationController::class, 'export'])->whereIn('type', ['wish', 'trip'])->whereNumber('id')->name('registrations.export');
    Route::get('/experience-applications', [ExperienceApplicationController::class, 'index'])->name('experience-applications.index');
    Route::patch('/experience-applications/{experienceApplication}/approve', [ExperienceApplicationController::class, 'approve'])->name('experience-applications.approve');
    Route::patch('/experience-applications/{experienceApplication}/reject', [ExperienceApplicationController::class, 'reject'])->name('experience-applications.reject');
});

require __DIR__.'/auth.php';
