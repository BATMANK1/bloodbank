<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\EligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The same numbers as the user's web dashboard (dashboard.view).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboards, EligibilityService $eligibility): JsonResponse
    {
        $dashboard = $dashboards->forUser($request->user(), $eligibility);

        return response()->json(['type' => $dashboard['type'], 'data' => $dashboard['data']]);
    }
}
