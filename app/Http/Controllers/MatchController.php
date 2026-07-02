<?php

namespace App\Http\Controllers;

use App\Models\GameMatch;
use App\Support\DateTimePayload;
use Inertia\Inertia;
use Inertia\Response;

class MatchController extends Controller
{
    public function show(GameMatch $match): Response
    {
        $match->load(['competition', 'homeTeam', 'awayTeam', 'events.team']);

        return Inertia::render('Match', [
            'competition' => [
                'name' => $match->competition->name,
                'slug' => $match->competition->slug,
                'country' => $match->competition->country,
            ],
            'match' => [
                'slug' => $match->slug,
                'status' => $match->status,
                'starts_at' => DateTimePayload::local($match->starts_at),
                'venue' => $match->venue,
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
                'home_possession' => $match->home_possession,
                'away_possession' => $match->away_possession,
                'home_shots' => $match->home_shots,
                'away_shots' => $match->away_shots,
                'lineups' => $match->lineups,
                'home_team' => $this->teamPayload($match->homeTeam),
                'away_team' => $this->teamPayload($match->awayTeam),
                'events' => $match->events
                    ->sortBy('minute')
                    ->values()
                    ->map(fn ($event) => [
                        'type' => $event->type,
                        'minute' => $event->minute,
                        'player_name' => $event->player_name,
                        'team' => $event->team ? $this->teamPayload($event->team) : null,
                        'metadata' => $event->metadata,
                    ])
                    ->all(),
            ],
        ]);
    }

    private function teamPayload($team): array
    {
        return [
            'name' => $team->name,
            'slug' => $team->slug,
            'short_name' => $team->short_name,
            'flag' => $team->flag,
            'crest_url' => $team->crest_url,
        ];
    }
}
