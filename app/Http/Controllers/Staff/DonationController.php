<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Recording donations (donations.record). Phase 5 builds the real form; for
 * now the "Record donation" button on an appointment opens this placeholder.
 */
class DonationController extends Controller
{
    public function create(Request $request): View
    {
        $appointment = $request->filled('appointment')
            ? Appointment::with('donor.user')->find($request->integer('appointment'))
            : null;

        return view('staff.donations.create', ['appointment' => $appointment]);
    }
}
