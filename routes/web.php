<?php
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PasswordController;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ClassifyController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(SecurityHeaders::class)->group(function () {
    Route::redirect('/', '/dashboard');

    Route::middleware('guest')->group(function () {
        Route::view('/login', 'login')->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    });

    Route::middleware(['auth', 'auth.session', EnsureActive::class])->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::resource('tickets', TicketController::class)->only('index', 'create', 'show');
        Route::post('/tickets', [TicketController::class, 'store'])->middleware('throttle:10,1,ticket')->name('tickets.store');
        Route::post('/tickets/{ticket}/comments', [TicketController::class, 'comment'])
            ->middleware('throttle:20,1,comment')->name('tickets.comments.store');

        Route::post('/tickets/classify', ClassifyController::class)
            ->middleware('throttle:30,1,classify')->name('tickets.classify');

        Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:5,1,password')->name('password.update');
        Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
        Route::get('/tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'attachment'])
            ->scopeBindings()
            ->name('tickets.attachments.show');
        Route::patch('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');

        Route::patch('/tickets/{ticket}/archive', [TicketController::class, 'archive'])->name('tickets.archive');
        Route::patch('/tickets/{ticket}/restore', [TicketController::class, 'restore'])->name('tickets.restore');
        Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

        Route::middleware('can:staff')->group(function () {
            Route::resource('assets', AssetController::class)->only('index', 'store', 'show', 'update');
        });

        Route::middleware('can:admin')->group(function () {
            Route::resource('users', UserController::class)->only('index', 'store', 'update');
            Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
            Route::resource('categories', CategoryController::class)->only('index', 'store', 'destroy');
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/csv', [ReportController::class, 'csv'])->name('reports.csv');
        });

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
        Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
        Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
