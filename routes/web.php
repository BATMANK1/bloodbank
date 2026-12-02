<?php

use App\Http\Controllers\Admin\BloodDriveController;
use App\Http\Controllers\Admin\HospitalController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Donor\AppointmentController as MyAppointmentController;
use App\Http\Controllers\Donor\DonationController as MyDonationController;
use App\Http\Controllers\Donor\EligibilityController as MyEligibilityController;
use App\Http\Controllers\Donor\ProfileController as MyProfileController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SoapController;
use App\Http\Controllers\Staff\AppointmentController;
use App\Http\Controllers\Staff\BloodRequestController;
use App\Http\Controllers\Staff\BloodTypeController;
use App\Http\Controllers\Staff\BloodUnitController;
use App\Http\Controllers\Staff\DonationController;
use App\Http\Controllers\Staff\DonorController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\ScreeningController;
use App\Http\Controllers\Staff\WebServicesDemoController;
use App\Http\Controllers\TelegramLinkController;
use App\Http\Middleware\SetApiLocale;
use Illuminate\Support\Facades\Route;

/*
| Login, registration and password routes come from Laravel Fortify.
| Every page below needs a logged-in user and a permission (SPEC §3): the
| "can:" middleware checks the permission, and the controllers check the
| policies for rules about a specific record.
*/

Route::redirect('/', '/dashboard');

// Language switcher (guests too: the login page has it)
Route::post('/locale', LocaleController::class)->name('locale.switch');

/*
| SOAP web service (SPEC §7). No web login: the token travels in the SOAP
| AuthHeader. Excluded from CSRF in bootstrap/app.php. Accept-Language picks
| the language of faults and eligibility reasons, like the REST API.
*/
Route::get('/soap/bloodbank', [SoapController::class, 'wsdl'])->name('soap.wsdl');
Route::post('/soap/bloodbank', [SoapController::class, 'handle'])
    ->middleware([SetApiLocale::class, 'throttle:api'])
    ->name('soap.handle');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('can:dashboard.view')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('can:profile.manage-own')
        ->name('profile.edit');

    // Own API tokens (desktop app, SOAP, MCP), on the profile page
    Route::middleware('can:profile.manage-own')->group(function () {
        Route::post('/profile/tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
        Route::delete('/profile/tokens/{tokenId}', [ApiTokenController::class, 'destroy'])
            ->whereNumber('tokenId')
            ->name('api-tokens.destroy');

        // Telegram link (SPEC 12): one-time code for /link, or disconnect
        Route::post('/profile/telegram', [TelegramLinkController::class, 'store'])->name('telegram.link');
        Route::delete('/profile/telegram', [TelegramLinkController::class, 'destroy'])->name('telegram.unlink');
    });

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

    // Staff: donors (DonorPolicy checks donors.create / update / delete)
    Route::resource('donors', DonorController::class)->middleware('can:donors.view');
    Route::post('/donors/{donor}/deferral', [DonorController::class, 'defer'])
        ->middleware('can:donors.update')
        ->name('donors.defer');
    Route::delete('/donors/{donor}/deferral', [DonorController::class, 'clearDeferral'])
        ->middleware('can:donors.update')
        ->name('donors.clear-deferral');

    // Staff: appointments
    Route::get('/appointments', [AppointmentController::class, 'index'])
        ->middleware('can:appointments.view-all')
        ->name('appointments.index');
    Route::middleware('can:appointments.manage')->group(function () {
        Route::patch('/appointments/{appointment}/confirm', [AppointmentController::class, 'confirm'])->name('appointments.confirm');
        Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
        Route::patch('/appointments/{appointment}/no-show', [AppointmentController::class, 'noShow'])->name('appointments.no-show');
    });

    // Staff: donations
    Route::middleware('can:donations.record')->group(function () {
        Route::get('/donations/create', [DonationController::class, 'create'])->name('donations.create');
        Route::post('/donations', [DonationController::class, 'store'])->name('donations.store');
    });
    Route::middleware('can:donations.view-all')->group(function () {
        Route::get('/donations', [DonationController::class, 'index'])->name('donations.index');
        Route::get('/donations/{donation}', [DonationController::class, 'show'])->name('donations.show');
    });

    // Staff: lab screening
    Route::middleware('can:screenings.record')->group(function () {
        Route::get('/screenings', [ScreeningController::class, 'index'])->name('screenings.index');
        Route::get('/donations/{donation}/screening', [ScreeningController::class, 'create'])->name('screenings.create');
        Route::post('/donations/{donation}/screening', [ScreeningController::class, 'store'])->name('screenings.store');
    });

    // Staff: inventory (BloodUnitPolicy checks inventory.manage)
    Route::middleware('can:inventory.view')->group(function () {
        Route::get('/inventory', [BloodUnitController::class, 'index'])->name('blood-units.index');
        Route::get('/inventory/stock', [BloodUnitController::class, 'stock'])->name('blood-units.stock');
        Route::get('/inventory/{blood_unit}', [BloodUnitController::class, 'show'])->name('blood-units.show');
        Route::patch('/inventory/{blood_unit}/discard', [BloodUnitController::class, 'discard'])->name('blood-units.discard');
        Route::patch('/inventory/{blood_unit}/storage', [BloodUnitController::class, 'updateStorage'])->name('blood-units.storage');
    });

    // Hospital blood requests (BloodRequestPolicy checks create / approve / fulfil and the status)
    Route::middleware('can:requests.view')->group(function () {
        Route::get('/blood-requests', [BloodRequestController::class, 'index'])->name('blood-requests.index');
        Route::get('/blood-requests/create', [BloodRequestController::class, 'create'])->name('blood-requests.create');
        Route::post('/blood-requests', [BloodRequestController::class, 'store'])->name('blood-requests.store');
        Route::get('/blood-requests/{blood_request}', [BloodRequestController::class, 'show'])->name('blood-requests.show');
        Route::patch('/blood-requests/{blood_request}/approve', [BloodRequestController::class, 'approve'])->name('blood-requests.approve');
        Route::patch('/blood-requests/{blood_request}/reject', [BloodRequestController::class, 'reject'])->name('blood-requests.reject');
        Route::patch('/blood-requests/{blood_request}/cancel', [BloodRequestController::class, 'cancel'])->name('blood-requests.cancel');
        Route::get('/blood-requests/{blood_request}/fulfil', [BloodRequestController::class, 'preview'])->name('blood-requests.preview');
        Route::post('/blood-requests/{blood_request}/fulfil', [BloodRequestController::class, 'fulfil'])->name('blood-requests.fulfil');
        Route::get('/blood-requests/{blood_request}/slip', [BloodRequestController::class, 'slip'])->name('blood-requests.slip');
    });

    // Reports (CSV export also needs reports.export, checked in the controller)
    Route::middleware('can:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{table}.csv', [ReportController::class, 'export'])->name('reports.export');
    });

    // REST vs SOAP demo page (SPEC §7): sends real HTTP calls to our own API and SOAP service
    Route::middleware('can:webservices.demo')->group(function () {
        Route::get('/webservices-demo', [WebServicesDemoController::class, 'index'])->name('webservices.demo');
        Route::post('/webservices-demo/{panel}', [WebServicesDemoController::class, 'send'])
            ->whereIn('panel', ['rest', 'soap'])
            ->name('webservices.send');
    });

    // Own notifications (every logged-in user)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');

    // Donor portal: always the logged-in donor's own data (DonorPolicy::usePortal)
    Route::prefix('my')->name('my.')->group(function () {
        Route::get('/profile', [MyProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [MyProfileController::class, 'update'])->name('profile.update');
        Route::get('/eligibility', MyEligibilityController::class)->name('eligibility');
        Route::get('/donations', [MyDonationController::class, 'index'])
            ->middleware('can:donations.view-own')
            ->name('donations.index');

        Route::middleware('can:appointments.book-own')->group(function () {
            Route::get('/appointments', [MyAppointmentController::class, 'index'])->name('appointments.index');
            Route::get('/appointments/create', [MyAppointmentController::class, 'create'])->name('appointments.create');
            Route::post('/appointments', [MyAppointmentController::class, 'store'])->name('appointments.store');
            Route::patch('/appointments/{appointment}/cancel', [MyAppointmentController::class, 'cancel'])->name('appointments.cancel');
        });
    });
});
