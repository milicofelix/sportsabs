<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Team;
use App\Support\MatchPayload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamsController extends Controller
{
    public function __invoke(Request $request, MatchPayload $payload): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $search = $request->string('search')->trim()->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;

        $teams = Team::query()
            ->with(['competition'])
            ->withCount('players')
            ->when($competitionSlug !== '', fn ($query) => $query
                ->whereHas('competition', fn ($competitionQuery) => $competitionQuery->where('slug', $competitionSlug)))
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
                'competition' => $competitionSlug,
                'search' => $search,
            ],
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
            ] : null,
            'competitions' => Competition::query()
                ->withCount('teams')
                ->orderBy('name')
                ->get()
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
