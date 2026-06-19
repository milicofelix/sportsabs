<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;
use App\Support\MatchPayload;
use Inertia\Inertia;
use Inertia\Response;

class FavoritesController extends Controller
{
    public function __invoke(MatchPayload $matchPayload): Response
    {
        return Inertia::render('Favorites', [
            'competitions' => Competition::query()
                ->withCount(['teams', 'matches'])
                ->orderBy('name')
                ->get()
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'season' => $competition->season,
                    'teams_count' => $competition->teams_count,
                    'matches_count' => $competition->matches_count,
                ])
                ->all(),
            'teams' => Team::query()
                ->with('competition')
                ->orderBy('name')
                ->get()
                ->map(fn (Team $team) => [
                    'name' => $team->name,
                    'slug' => $team->slug,
                    'short_name' => $team->short_name,
                    'flag' => $team->flag,
                    'crest_url' => $team->crest_url,
                    'group_name' => $team->group_name,
                    'competition' => [
                        'name' => $team->competition->name,
                        'slug' => $team->competition->slug,
                    ],
                ])
                ->all(),
            'upcomingMatches' => GameMatch::query()
                ->where('status', 'scheduled')
                ->with(['competition', 'homeTeam', 'awayTeam'])
                ->orderBy('starts_at')
                ->get()
                ->map(fn (GameMatch $match) => $matchPayload->forMatch($match))
                ->all(),
        ]);
    }

    private function teamPayload(Team $team): array
    {
        return [
            'name' => $team->name,
            'slug' => $team->slug,
            'short_name' => $team->short_name,
            'flag' => $team->flag,
            'crest_url' => $team->crest_url,
            'group_name' => $team->group_name,
        ];
    }
}
