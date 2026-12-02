<?php

use App\Http\Controllers\Admin\BloodDriveController;
use App\Http\Controllers\Admin\HospitalController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\BloodTypeController;
use Illuminate\Support\Facades\Route;

/*
| Login, registration and password routes come from Laravel Fortify.
| Every page below needs a logged-in user and a permission (SPEC §3): the
| "can:" middleware checks the permission, and the controllers check the
| policies for rules about a specific record.
*/

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('can:dashboard.view')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('can:profile.manage-own')
        ->name('profile.edit');

    // Admin: users
    Route::middleware('can:users.manage')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    });

    // Admin: roles & permissions
    Route::resource('roles', RoleController::class)
        ->except(['show'])
        ->middleware('can:roles.manage');

    // Hospitals: view for staff, manage for admins (checked by HospitalPolicy)
    Route::resource('hospitals', HospitalController::class)
        ->middleware('can:hospitals.view');

    // Blood drives: view for everyone with drives.view, manage for admins (BloodDrivePolicy)
    Route::resource('blood-drives', BloodDriveController::class)
        ->except(['destroy'])
        ->middleware('can:drives.view');
    Route::patch('/blood-drives/{blood_drive}/cancel', [BloodDriveController::class, 'cancel'])
        ->middleware('can:drives.manage')
        ->name('blood-drives.cancel');

    // Blood types and compatibility (read-only)
    Route::get('/blood-types', [BloodTypeController::class, 'index'])
        ->middleware('can:inventory.view')
        ->name('blood-types.index');
});
