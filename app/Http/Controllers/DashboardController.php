<?php

namespace App\Http\Controllers;

use App\Services\RoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Placeholder dashboard: greets the user and describes their role.
     * The real statistics come from DashboardService in Phase 7.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $role = $user->getRoleNames()->first() ?? 'other';

        return view('dashboard', [
            'userName' => $user->name,
            'roleLabel' => RoleService::label($role),
            'roleIntro' => Lang::has("app.dashboard.role_intro.$role")
                ? __("app.dashboard.role_intro.$role")
                : __('app.dashboard.role_intro.other'),
        ]);
    }
}
