<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\SportsEventCatalog;
use App\Support\StandingsPayload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StandingsController extends Controller
{
    public function __invoke(Request $request, StandingsPayload $standingsPayload, SportsEventCatalog $events): Response
    {
        $eventSlug = $request->string('event')->toString();
        $competitionSlug = $request->string('competition')->toString();
        $requestedCompetition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;
        $activeEvent = $events->activeEventSlug($eventSlug !== '' ? $eventSlug : null, $requestedCompetition);
        $competition = $requestedCompetition ?? $events->competitionFor($activeEvent);
        $eventCompetitions = $events->competitionsForEvent($activeEvent);

        return Inertia::render('Standings', [
            'filters' => [
                'event' => $activeEvent,
                'competition' => $competition?->slug ?? '',
            ],
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'season' => $competition->season,
                'country' => $competition->country,
            ] : null,
            'events' => $events->events($activeEvent),
            'competitions' => $eventCompetitions
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'country' => $competition->country,
                    'teams_count' => $competition->teams_count,
                    'matches_count' => $competition->matches_count,
                ])
                ->all(),
            'standings' => $competition ? $standingsPayload->forCompetition($competition) : [],
        ]);
    }
}
