<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\EligibilityService;
use App\Services\RoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;

/**
 * The dashboard. Which one a user sees depends on their permissions, not
 * their role name, so a custom role gets the closest fitting dashboard:
 * users.manage → admin, donations.record → technician, a donor profile with
 * appointments.book-own → donor, otherwise a short welcome.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboards, EligibilityService $eligibility): View
    {
        $user = $request->user();
        $role = $user->getRoleNames()->first() ?? 'other';

        $common = [
            'userName' => $user->name,
            'roleLabel' => RoleService::label($role),
        ];

        if ($user->can('users.manage')) {
            return view('dashboard.admin', [...$common, 'data' => $dashboards->admin()]);
        }

        if ($user->can('donations.record')) {
            return view('dashboard.technician', [...$common, 'data' => $dashboards->technician()]);
        }

        $donor = $user->can('appointments.book-own') ? $user->donor()->first() : null;
        if ($donor !== null) {
            return view('dashboard.donor', [...$common, 'data' => $dashboards->donor($donor, $eligibility)]);
        }

        return view('dashboard.basic', [
            ...$common,
            'roleIntro' => Lang::has("app.dashboard.role_intro.$role")
                ? __("app.dashboard.role_intro.$role")
                : __('app.dashboard.role_intro.other'),
        ]);
    }
}
