<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;
use App\Support\DateTimePayload;
use App\Support\StandingsCalculator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function show(Request $request, string $team, StandingsCalculator $standingsCalculator): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;

        $team = Team::query()
            ->with(['competition', 'players'])
            ->where('slug', $team)
            ->when($competition, fn ($query) => $query->where('competition_id', $competition->id))
            ->orderByDesc('id')
            ->firstOrFail();

        $team->load(['competition', 'players']);

        $standing = $standingsCalculator->forCompetition($team->competition)
            ->flatten(1)
            ->values()
            ->firstWhere('team.id', $team->id);

        $matches = GameMatch::query()
            ->where(fn ($query) => $query
                ->where('home_team_id', $team->id)
                ->orWhere('away_team_id', $team->id))
            ->with(['homeTeam', 'awayTeam'])
            ->orderByDesc('starts_at')
            ->get();

        return Inertia::render('Team', [
            'competition' => [
                'name' => $team->competition->name,
                'slug' => $team->competition->slug,
                'country' => $team->competition->country,
            ],
            'team' => [
                'name' => $team->name,
                'slug' => $team->slug,
                'flag' => $team->flag,
                'crest_url' => $team->crest_url,
                'group_name' => $team->group_name,
                'standing' => [
                    'position' => $this->positionFor($team, $standingsCalculator),
                    'played' => $standing['played'] ?? 0,
                    'wins' => $standing['wins'] ?? 0,
                    'draws' => $standing['draws'] ?? 0,
                    'losses' => $standing['losses'] ?? 0,
                    'goal_difference' => $standing['goal_difference'] ?? 0,
                    'points' => $standing['points'] ?? 0,
                ],
                'players' => $team->players
                    ->groupBy('position')
                    ->map(fn ($players) => $players->map(fn ($player) => [
                        'name' => $player->name,
                        'shirt_number' => $player->shirt_number,
                    ])->values())
                    ->toArray(),
            ],
            'matches' => $matches->map(fn (GameMatch $match) => [
                'slug' => $match->slug,
                'status' => $match->status,
                'starts_at' => DateTimePayload::local($match->starts_at),
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
                'home_team' => $this->teamPayload($match->homeTeam),
                'away_team' => $this->teamPayload($match->awayTeam),
            ])->all(),
        ]);
    }

    private function positionFor(Team $team, StandingsCalculator $standingsCalculator): int
    {
        return $standingsCalculator->forCompetition($team->competition)
            ->get($team->group_name)
            ?->values()
            ->search(fn (array $row) => $row['team']->id === $team->id) + 1;
    }

    private function teamPayload(Team $team): array
    {
        return [
            'name' => $team->name,
            'slug' => $team->slug,
            'flag' => $team->flag,
        ];
    }
}
