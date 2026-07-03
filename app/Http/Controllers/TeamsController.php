<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Team;
use App\Support\MatchPayload;
use App\Support\SportsEventCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamsController extends Controller
{
    public function __invoke(Request $request, MatchPayload $payload, SportsEventCatalog $events): Response
    {
        $eventSlug = $request->string('event')->toString();
        $competitionSlug = $request->string('competition')->toString();
        $search = $request->string('search')->trim()->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;
        $activeEvent = $events->activeEventSlug($eventSlug !== '' ? $eventSlug : null, $competition);
        $eventCompetitions = $events->competitionsForEvent($activeEvent);

        $teams = Team::query()
            ->with(['competition'])
            ->withCount('players')
            ->when($competitionSlug !== '', fn ($query) => $query
                ->whereHas('competition', fn ($competitionQuery) => $competitionQuery->where('slug', $competitionSlug)))
            ->when($competitionSlug === '', fn ($query) => $query->whereIn('competition_id', $eventCompetitions->pluck('id')))
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get()
            ->map(fn (Team $team) => [
                ...$payload->team($team),
                'players_count' => $team->players_count,
                'competition' => [
                    'name' => $team->competition->name,
                    'slug' => $team->competition->slug,
                ],
            ])
            ->all();

        return Inertia::render('Teams', [
            'filters' => [
                'event' => $activeEvent,
                'competition' => $competitionSlug,
                'search' => $search,
            ],
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
            ] : null,
            'events' => $events->events($activeEvent),
            'competitions' => $eventCompetitions
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'country' => $competition->country,
                    'teams_count' => $competition->teams_count,
                ])
                ->all(),
            'teams' => $teams,
        ]);
    }
}
