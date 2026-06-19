<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;
use Inertia\Inertia;
use Inertia\Response;

class FavoritesController extends Controller
{
    public function __invoke(): Response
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
                ->map(fn (GameMatch $match) => [
                    'slug' => $match->slug,
                    'status' => $match->status,
                    'starts_at' => $match->starts_at?->toIso8601String(),
                    'venue' => $match->venue,
                    'home_score' => $match->home_score,
                    'away_score' => $match->away_score,
                    'competition' => [
                        'name' => $match->competition->name,
                        'slug' => $match->competition->slug,
                    ],
                    'home_team' => $this->teamPayload($match->homeTeam),
                    'away_team' => $this->teamPayload($match->awayTeam),
                ])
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
