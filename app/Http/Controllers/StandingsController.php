<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\StandingsPayload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StandingsController extends Controller
{
    public function __invoke(Request $request, StandingsPayload $standingsPayload): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : Competition::query()->where('slug', 'copa-do-mundo-2026')->first()
                ?? Competition::query()->firstOrFail();

        return Inertia::render('Standings', [
            'filters' => [
                'competition' => $competition->slug,
            ],
            'competition' => [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'season' => $competition->season,
                'country' => $competition->country,
            ],
            'competitions' => Competition::query()
                ->withCount(['teams', 'matches'])
                ->orderBy('name')
                ->get()
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'country' => $competition->country,
                    'teams_count' => $competition->teams_count,
                    'matches_count' => $competition->matches_count,
                ])
                ->all(),
            'standings' => $standingsPayload->forCompetition($competition),
        ]);
    }
}
