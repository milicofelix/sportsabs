<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\SportsEventCatalog;
use App\Support\StatisticsLeaderboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function __invoke(Request $request, StatisticsLeaderboard $leaderboard, SportsEventCatalog $events): Response
    {
        $eventSlug = $request->string('event')->toString();
        $competitionSlug = $request->string('competition')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;
        $activeEvent = $events->activeEventSlug($eventSlug !== '' ? $eventSlug : null, $competition);
        $eventCompetitions = $events->competitionsForEvent($activeEvent);

        return Inertia::render('Statistics', [
            'filters' => [
                'event' => $activeEvent,
                'competition' => $competitionSlug,
            ],
            'events' => $events->events($activeEvent),
            'competitions' => $eventCompetitions
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'country' => $competition->country,
                    'matches_count' => $competition->matches_count,
                ])
                ->all(),
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
            ] : null,
            'topScorers' => $leaderboard->topScorers($competition, competitionIds: $competition ? null : $eventCompetitions->pluck('id')->all()),
            'topAssists' => $leaderboard->topAssists($competition, competitionIds: $competition ? null : $eventCompetitions->pluck('id')->all()),
            'cards' => $leaderboard->cards($competition, competitionIds: $competition ? null : $eventCompetitions->pluck('id')->all()),
        ]);
    }
}
