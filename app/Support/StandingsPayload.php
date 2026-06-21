<?php

namespace App\Support;

use App\Models\Competition;

class StandingsPayload
{
    public function __construct(private readonly StandingsCalculator $standingsCalculator) {}

    public function forCompetition(Competition $competition): array
    {
        return $this->standingsCalculator->forCompetition($competition)
            ->map(fn ($rows) => $rows->values()->map(fn (array $row, int $index) => [
                'position' => $index + 1,
                'team' => [
                    'name' => $row['team']->name,
                    'slug' => $row['team']->slug,
                    'short_name' => $row['team']->short_name,
                    'flag' => $row['team']->flag,
                    'crest_url' => $row['team']->crest_url,
                    'group_name' => $row['team']->group_name,
                ],
                'played' => $row['played'],
                'wins' => $row['wins'],
                'draws' => $row['draws'],
                'losses' => $row['losses'],
                'goals_for' => $row['goals_for'],
                'goals_against' => $row['goals_against'],
                'goal_difference' => $row['goal_difference'],
                'fair_play_points' => $row['fair_play_points'] ?? null,
                'points' => $row['points'],
            ]))
            ->toArray();
    }
}
