<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(DashboardService $dashboard): View
    {
        return view('home', [
            'statusCounts' => $dashboard->advertCountsByStatus(),
            'roleCounts' => $dashboard->userCountsByRole(),
            'topAdverts' => $dashboard->topAdverts(),
            'serviceStats' => $dashboard->serviceStats(),
            'latestExports' => $dashboard->latestExports(),
        ]);
    }
}
