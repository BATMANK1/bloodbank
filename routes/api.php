<?php

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BloodRequestController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DonationController;
use App\Http\Controllers\Api\V1\DonorController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\MyAccountController;
use App\Http\Controllers\Api\V1\ReferenceDataController;
use Illuminate\Support\Facades\Route;

/*
| REST API v1 (SPEC §6). Every route is under /api/v1, uses Sanctum bearer
| tokens and is limited to 60 requests a minute per token (5 for login).
| The "can:" middleware checks the permission; controllers, Form Requests and
| Policies check the rules about a specific record, exactly like the web.
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('auth.login');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

        Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');

        // Reference data
        Route::get('/blood-types', [ReferenceDataController::class, 'bloodTypes'])->name('blood-types.index');
        Route::get('/blood-drives', [ReferenceDataController::class, 'bloodDrives'])->middleware('can:drives.view')->name('blood-drives.index');
        Route::get('/hospitals', [ReferenceDataController::class, 'hospitals'])->middleware('can:hospitals.view')->name('hospitals.index');

        // The donor's own data (never takes a donor id)
        Route::prefix('me')->name('me.')->group(function () {
            Route::get('/eligibility', [MyAccountController::class, 'eligibility'])->name('eligibility');
            Route::get('/donations', [MyAccountController::class, 'donations'])->middleware('can:donations.view-own')->name('donations');
            Route::middleware('can:appointments.book-own')->group(function () {
                Route::get('/appointments', [MyAccountController::class, 'appointments'])->name('appointments.index');
                Route::post('/appointments', [MyAccountController::class, 'book'])->name('appointments.store');
                Route::delete('/appointments/{appointment}', [MyAccountController::class, 'cancel'])->name('appointments.destroy');
            });
        });

        // Donors
        Route::get('/donors', [DonorController::class, 'index'])->middleware('can:donors.view')->name('donors.index');
        Route::post('/donors', [DonorController::class, 'store'])->middleware('can:donors.create')->name('donors.store');
        Route::get('/donors/{donor}', [DonorController::class, 'show'])->middleware('can:donors.view')->name('donors.show');
        Route::put('/donors/{donor}', [DonorController::class, 'update'])->middleware('can:donors.update')->name('donors.update');

        // Appointments (staff)
        Route::get('/appointments', [AppointmentController::class, 'index'])->middleware('can:appointments.view-all')->name('appointments.index');
        Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->middleware('can:appointments.manage')->name('appointments.status');

        // Donations and screening
        Route::get('/donations', [DonationController::class, 'index'])->middleware('can:donations.view-all')->name('donations.index');
        Route::post('/donations', [DonationController::class, 'store'])->middleware('can:donations.record')->name('donations.store');
        Route::post('/donations/{donation}/screening', [DonationController::class, 'screen'])->middleware('can:screenings.record')->name('donations.screening');

        // Inventory
        Route::middleware('can:inventory.view')->group(function () {
            Route::get('/inventory/summary', [InventoryController::class, 'summary'])->name('inventory.summary');
            Route::get('/blood-units', [InventoryController::class, 'units'])->name('blood-units.index');
        });

        // Hospital blood requests
        Route::middleware('can:requests.view')->group(function () {
            Route::get('/blood-requests', [BloodRequestController::class, 'index'])->name('blood-requests.index');
            Route::post('/blood-requests', [BloodRequestController::class, 'store'])->middleware('can:requests.create')->name('blood-requests.store');
            Route::get('/blood-requests/{blood_request}', [BloodRequestController::class, 'show'])->name('blood-requests.show');
            Route::post('/blood-requests/{blood_request}/approve', [BloodRequestController::class, 'approve'])->middleware('can:requests.approve')->name('blood-requests.approve');
            Route::post('/blood-requests/{blood_request}/reject', [BloodRequestController::class, 'reject'])->middleware('can:requests.approve')->name('blood-requests.reject');
            Route::post('/blood-requests/{blood_request}/fulfil', [BloodRequestController::class, 'fulfil'])->middleware('can:requests.fulfil')->name('blood-requests.fulfil');
        });
    });
});
