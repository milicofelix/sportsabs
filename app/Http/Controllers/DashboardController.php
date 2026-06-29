<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\DashboardData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardData $dashboardData, ?Competition $competition = null): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $competition ??= $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;

        $competition ??= Competition::query()->where('slug', 'copa-do-mundo-2026')->first()
            ?? Competition::query()->firstOrFail();

        return Inertia::render('Dashboard', $dashboardData->forCompetition($competition));
    }
}
