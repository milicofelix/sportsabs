<?php

namespace App\Support;

use App\Models\Competition;
use Illuminate\Support\Collection;

class StandingsPayload
{
    public function __construct(private readonly StandingsCalculator $standingsCalculator) {}

    public function forCompetition(Competition $competition): array
    {
        $groups = $this->standingsCalculator->forCompetition($competition)
            ->map(fn (Collection $rows) => $rows->values()->map(fn (array $row, int $index) => [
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
            ]));
        $qualifiedThirds = $this->qualifiedThirdPlaceSlugs($groups);

        return $groups
            ->map(fn (Collection $rows) => $rows->map(function (array $row) use ($qualifiedThirds, $rows): array {
                $status = $this->qualificationStatus($row, $qualifiedThirds, $rows);

                return [
                    ...$row,
                    'qualification_status' => $status['status'],
                    'qualification_label' => $status['label'],
                ];
            }))
            ->toArray();
    }

    private function qualifiedThirdPlaceSlugs(Collection $groups): array
    {
        return $groups
            ->map(fn (Collection $rows) => $rows->firstWhere('position', 3))
            ->filter()
            ->sortBy([
                ['points', 'desc'],
                ['goal_difference', 'desc'],
                ['goals_for', 'desc'],
                ['fair_play_points', 'desc'],
                ['team.name', 'asc'],
            ])
            ->take(8)
            ->pluck('team.slug')
            ->all();
    }

    private function qualificationStatus(array $row, array $qualifiedThirds, Collection $groupRows): array
    {
        if ($row['position'] <= 2) {
            return ['status' => 'direct', 'label' => 'Classifica'];
        }

        if ($row['position'] === 3) {
            if (in_array($row['team']['slug'], $qualifiedThirds, true)) {
                return ['status' => 'third_qualified', 'label' => 'Índice técnico'];
            }

            return ['status' => 'third_risk', 'label' => '3º em risco'];
        }

        $groupComplete = $groupRows->every(fn (array $groupRow) => ($groupRow['played'] ?? 0) >= 3);

        return [
            'status' => $groupComplete ? 'eliminated' : 'outside',
            'label' => $groupComplete ? 'Eliminado' : 'Fora da zona',
        ];
    }
}
