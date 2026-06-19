<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;

class DashboardData
{
    public function __construct(
        private readonly CompetitionStats $stats,
        private readonly StandingsCalculator $standingsCalculator,
    ) {}

    public function forCompetition(Competition $competition): array
    {
        $competition->loadCount(['teams', 'matches']);

        return [
            'competition' => $this->competitionPayload($competition),
            'competitions' => $this->competitionsPayload(),
            'standings' => $this->standingsPayload($competition),
            'upcomingMatches' => $this->matchesPayload(
                $competition->matches()
                    ->where('status', 'scheduled')
                    ->with(['homeTeam', 'awayTeam'])
                    ->orderBy('starts_at')
                    ->limit(4)
                    ->get()
            ),
            'recentMatches' => $this->matchesPayload(
                $competition->matches()
                    ->where('status', 'finished')
                    ->with(['homeTeam', 'awayTeam'])
                    ->latest('starts_at')
                    ->limit(4)
                    ->get()
            ),
            'topScorers' => $this->stats->topScorers($competition),
            'topAssists' => $this->stats->topAssists($competition),
            'cards' => $this->stats->cards($competition),
        ];
    }

    private function competitionPayload(Competition $competition): array
    {
        return [
            'name' => $competition->name,
            'slug' => $competition->slug,
            'season' => $competition->season,
            'teams_count' => $competition->teams_count,
            'matches_count' => $competition->matches_count,
        ];
    }

    private function competitionsPayload(): array
    {
        return Competition::query()
            ->withCount(['teams', 'matches'])
            ->orderBy('name')
            ->get()
            ->map(fn (Competition $competition) => $this->competitionPayload($competition))
            ->all();
    }

    private function standingsPayload(Competition $competition): array
    {
        return $this->standingsCalculator->forCompetition($competition)
            ->map(fn ($rows) => $rows->values()->map(fn (array $row, int $index) => [
                'position' => $index + 1,
                'team' => $this->teamPayload($row['team']),
                'played' => $row['played'],
                'wins' => $row['wins'],
                'draws' => $row['draws'],
                'losses' => $row['losses'],
                'goals_for' => $row['goals_for'],
                'goals_against' => $row['goals_against'],
                'goal_difference' => $row['goal_difference'],
                'points' => $row['points'],
            ]))
            ->toArray();
    }

    private function matchesPayload($matches): array
    {
        return $matches->map(fn (GameMatch $match) => [
            'slug' => $match->slug,
            'status' => $match->status,
            'starts_at' => $match->starts_at?->toIso8601String(),
            'venue' => $match->venue,
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'home_team' => $this->teamPayload($match->homeTeam),
            'away_team' => $this->teamPayload($match->awayTeam),
        ])->all();
    }

    private function teamPayload($team): array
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
