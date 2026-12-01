<?php

use App\Http\Controllers\Admin\ClaimController as AdminClaimController;
use App\Http\Controllers\Admin\SuspensionAppealController as AdminSuspensionAppealController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ItemController as AdminItemController;
use App\Http\Controllers\Admin\ItemTransactionController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\SuspensionAppealController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Models\Claim;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public catalog: anyone can browse/search, logged in or not,
// same as the search bar on the front page.
Route::get('/items', [ItemController::class, 'index'])->name('items.index');
Route::get('/items/{report}', [ItemController::class, 'show'])->name('items.show');

Route::get('/dashboard', function () {
    $user = request()->user();

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return view('dashboard', [
        // Preview only — "View all reports" on the page links to the full list.
        'reports' => $user->reports()->latest('date')->take(5)->get(),
        'claims' => $user->claims()->with('report')->latest()->take(5)->get(),
        // Whichever approved claim is waiting on pickup, if any.
        'pickupClaim' => $user->claims()->with('report')
            ->where('status', Claim::STATUS_APPROVED)
            ->latest()
            ->first(),
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

// Suspension lock screen and appeal (reachable while suspended)
Route::middleware('auth')->group(function () {
    Route::get('/suspended', [SuspensionAppealController::class, 'show'])
        ->name('suspended.show');

    Route::post('/suspended/appeal', [SuspensionAppealController::class, 'store'])
        ->middleware('throttle:5,60')
        ->name('suspended.appeal');
});

// Authenticated user features
Route::middleware(['auth', 'verified'])->group(function () {
    // "My reports" — everything the logged-in user has submitted.
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Dashboard buttons: "I lost an item" and "I found an item"
    Route::get('/report/{type}', [ReportController::class, 'create'])
        ->whereIn('type', ['lost', 'found'])
        ->name('reports.create');
    Route::post('/report/{type}', [ReportController::class, 'store'])
        ->whereIn('type', ['lost', 'found'])
        ->name('reports.store');

    // User notifications
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.readAll');

    // User claims
    Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
    Route::get('/items/{report}/claim', [ClaimController::class, 'create'])->name('claims.create');
    Route::post('/items/{report}/claim', [ClaimController::class, 'store'])->name('claims.store');

    // Administrator features
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {

        Route::get('/', AdminDashboardController::class)->name('dashboard');

        // Admin drop-offs and pickups
        Route::get('/transactions', [ItemTransactionController::class, 'index'])
            ->name('transactions.index');
        Route::post('/transactions/{report}/drop-off', [ItemTransactionController::class, 'recordDropOff'])
            ->name('transactions.dropoff');
        Route::post('/transactions/{claim}/pickup', [ItemTransactionController::class, 'confirmPickup'])
            ->name('transactions.pickup');

        // Admin item management
        Route::get('/items', [AdminItemController::class, 'index'])->name('items.index');
        Route::get('/items/{report}/edit', [AdminItemController::class, 'edit'])->name('items.edit');
        Route::patch('/items/{report}', [AdminItemController::class, 'update'])->name('items.update');

        // Admin claim review and decisions (Increment 12)
        Route::get('/claims', [AdminClaimController::class, 'index'])->name('claims.index');
        Route::get('/claims/{claim}', [AdminClaimController::class, 'show'])->name('claims.show');
        Route::post('/claims/{claim}/approve', [AdminClaimController::class, 'approve'])->name('claims.approve');
        Route::post('/claims/{claim}/reject', [AdminClaimController::class, 'reject'])->name('claims.reject');

        // Suspension appeals sent by suspended students
        Route::get('/appeals', [AdminSuspensionAppealController::class, 'index'])->name('appeals.index');
        Route::post('/appeals/{appeal}/approve', [AdminSuspensionAppealController::class, 'approve'])->name('appeals.approve');
        Route::post('/appeals/{appeal}/decline', [AdminSuspensionAppealController::class, 'decline'])->name('appeals.decline');

        // Admin reports and exports
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/csv', [AdminReportController::class, 'csv'])->name('reports.csv');
        Route::get('/reports/export/pdf', [AdminReportController::class, 'pdf'])->name('reports.pdf');

        // Admin user management
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
        Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';