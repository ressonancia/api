<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\AppMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class MetricsController extends Controller
{
    public function __construct(
        private AppMetricsService $appMetricsService,
    ) {}

    public function index(Organization $organization): JsonResponse
    {
        if (Auth::user()->cannot('view', $organization)) {
            abort(403);
        }

        $apps = $organization->apps()
            ->orderBy('created_at', 'desc')
            ->get();

        $connectionsByApp = $this->appMetricsService->getCurrentConnections($apps);

        $metrics = [];

        foreach ($apps as $app) {
            $metrics[] = [
                'id' => $app->id,
                'app_id' => $app->app_id,
                'app_name' => $app->app_name,
                'app_language_choice' => $app->app_language_choice,
                'organization_id' => $organization->id,
                'organization_name' => $organization->name,
                'current_connections' => $connectionsByApp[$app->id] ?? 0,
            ];
        }

        return response()->json($metrics);
    }
}
