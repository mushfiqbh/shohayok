<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\DonorManagementController;
use App\Http\Controllers\Admin\ReportReviewController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VolunteerReviewController;
use App\Http\Controllers\Blood\BloodRequestController;
use App\Http\Controllers\Blood\DonorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Health\HealthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Relief\ReliefController;
use App\Http\Controllers\Reports\DisasterReportController;
use App\Http\Controllers\Volunteer\VolunteerApplicationController;
use App\Http\Controllers\Volunteer\VolunteerTaskController;
use App\Models\DisasterReport;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\VolunteerProfile;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'stats' => [
            'reports' => DisasterReport::query()->approved()->count(),
            'donors' => Donor::query()->count(),
            'volunteers' => VolunteerProfile::query()->approved()->count(),
            'hospitals' => Hospital::query()->count(),
        ],
        'demoAccounts' => app()->environment('local'),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Module 2: disaster reports and map
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [DisasterReportController::class, 'index'])->name('index');
        Route::get('create', [DisasterReportController::class, 'create'])->name('create');
        Route::post('/', [DisasterReportController::class, 'store'])->name('store');
        Route::get('{report}', [DisasterReportController::class, 'show'])->name('show');
        Route::delete('{report}', [DisasterReportController::class, 'destroy'])->name('destroy');
    });

    // Module 3: blood donor network
    Route::prefix('blood')->name('blood.')->group(function () {
        Route::get('donors', [DonorController::class, 'index'])->name('donors.index');
        Route::get('donor', [DonorController::class, 'edit'])->name('donors.edit');
        Route::put('donor', [DonorController::class, 'save'])->name('donors.save');
        Route::delete('donor', [DonorController::class, 'destroy'])->name('donors.destroy');

        Route::get('requests', [BloodRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/create', [BloodRequestController::class, 'create'])->name('requests.create');
        Route::post('requests', [BloodRequestController::class, 'store'])->name('requests.store');
        Route::patch('requests/{bloodRequest}', [BloodRequestController::class, 'update'])->name('requests.update');
    });

    // Module 4: volunteer application (general users apply, admins approve)
    Route::middleware('role:user')->group(function () {
        Route::get('volunteer/apply', [VolunteerApplicationController::class, 'show'])->name('volunteer.apply');
        Route::post('volunteer/apply', [VolunteerApplicationController::class, 'store'])->name('volunteer.apply.store');
    });

    // Module 5: relief tracker
    Route::prefix('relief')->name('relief.')->group(function () {
        Route::get('/', [ReliefController::class, 'index'])->name('index');
        Route::get('create', [ReliefController::class, 'create'])->name('create');
        Route::post('offers', [ReliefController::class, 'storeOffer'])->name('offers.store');
        Route::post('needs', [ReliefController::class, 'storeNeed'])->name('needs.store');
        Route::patch('offers/{offer}/close', [ReliefController::class, 'closeOffer'])->name('offers.close');
        Route::patch('needs/{need}/fulfil', [ReliefController::class, 'fulfilNeed'])->name('needs.fulfil');
    });

    // Module 6: emergency health info
    Route::get('health', [HealthController::class, 'index'])->name('health.index');

    // Module 8: notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::patch('{notification}/read', [NotificationController::class, 'markRead'])->name('read');
        Route::post('read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
    });
});

// Volunteer area
Route::middleware(['auth', 'verified', 'role:volunteer'])
    ->prefix('volunteer')
    ->name('volunteer.')
    ->group(function () {
        Route::get('dashboard', [VolunteerTaskController::class, 'dashboard'])->name('dashboard');
        Route::patch('tasks/{task}/status', [VolunteerTaskController::class, 'updateStatus'])->name('tasks.status');
    });

// Admin area: dashboard, approvals, assignments, users
Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', [AnalyticsController::class, 'dashboard'])->name('dashboard');

        Route::get('reports', [ReportReviewController::class, 'index'])->name('reports.index');
        Route::patch('reports/{report}/approve', [ReportReviewController::class, 'approve'])->name('reports.approve');
        Route::patch('reports/{report}/reject', [ReportReviewController::class, 'reject'])->name('reports.reject');

        Route::get('volunteers', [VolunteerReviewController::class, 'index'])->name('volunteers.index');
        Route::patch('volunteers/{profile}/approve', [VolunteerReviewController::class, 'approve'])->name('volunteers.approve');
        Route::patch('volunteers/{profile}/reject', [VolunteerReviewController::class, 'reject'])->name('volunteers.reject');

        Route::get('tasks', [AdminTaskController::class, 'index'])->name('tasks.index');
        Route::post('tasks', [AdminTaskController::class, 'store'])->name('tasks.store');
        Route::patch('tasks/{task}/assign', [AdminTaskController::class, 'assign'])->name('tasks.assign');
        Route::delete('tasks/{task}', [AdminTaskController::class, 'destroy'])->name('tasks.destroy');

        Route::get('donors', [DonorManagementController::class, 'index'])->name('donors.index');
        Route::patch('donors/{donor}/toggle', [DonorManagementController::class, 'toggle'])->name('donors.toggle');

        Route::post('hospitals', [HealthController::class, 'store'])->name('hospitals.store');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
    });

require __DIR__.'/settings.php';
