<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\DashboardData;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardData $dashboardData, ?Competition $competition = null): Response
    {
        $competition ??= Competition::query()->where('slug', 'copa-do-mundo-2026')->first()
            ?? Competition::query()->firstOrFail();

        return Inertia::render('Dashboard', $dashboardData->forCompetition($competition));
    }
}
