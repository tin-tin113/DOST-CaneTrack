<?php

namespace App\Http\Controllers;

use App\Services\ProductionMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(public ProductionMetricsService $metrics) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $data = $this->metrics->getDashboardData($user);

        return view('dashboard', [
            'kpis' => $data['kpis'],
            'recentActivities' => $data['recent_activities'],
            'recentHarvests' => $data['recent_harvests'],
            'charts' => $data['charts'],
            'assignedFarms' => $user->isRecordkeeper()
                ? $user->assignedFarms()->with('farmer')->orderBy('name')->get()
                : collect(),
        ]);
    }
}
