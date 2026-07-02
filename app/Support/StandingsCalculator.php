<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;
use Illuminate\Support\Collection;

class StandingsCalculator
{
    public function forCompetition(Competition $competition): Collection
    {
        $teams = $competition->teams()->orderBy('group_name')->orderBy('name')->get();
        $pointsForWin = $this->pointsForWin($competition);

        if ($teams->contains(fn ($team) => is_array($team->metadata) && isset($team->metadata['standing']))) {
            return $teams
                ->map(fn ($team) => [
                    'team' => $team,
                    'played' => $team->metadata['standing']['played'] ?? 0,
                    'wins' => $team->metadata['standing']['wins'] ?? 0,
                    'draws' => $team->metadata['standing']['draws'] ?? 0,
                    'losses' => $team->metadata['standing']['losses'] ?? 0,
                    'goals_for' => $team->metadata['standing']['goals_for'] ?? 0,
                    'goals_against' => $team->metadata['standing']['goals_against'] ?? 0,
                    'goal_difference' => $team->metadata['standing']['goal_difference'] ?? 0,
                    'fair_play_points' => $team->metadata['standing']['fair_play_points'] ?? null,
                    'points' => $team->metadata['standing']['points'] ?? 0,
                    'manual_position' => $team->metadata['standing']['position'] ?? null,
                ])
                ->sortBy([
                    ['team.group_name', 'asc'],
                    ['points', 'desc'],
                    ['goal_difference', 'desc'],
                    ['goals_for', 'desc'],
                    ['fair_play_points', 'desc'],
                    ['manual_position', 'asc'],
                    ['team.name', 'asc'],
                ])
                ->values()
                ->groupBy(fn (array $row) => $row['team']->group_name ?: 'Geral');
        }

        $matches = $competition->matches()
            ->where('status', 'finished')
            ->where('stage', 'group')
            ->with(['homeTeam', 'awayTeam'])
            ->get();

        $rows = $teams->mapWithKeys(fn ($team) => [$team->id => [
            'team' => $team,
            'played' => 0,
            'wins' => 0,
            'draws' => 0,
            'losses' => 0,
            'goals_for' => 0,
            'goals_against' => 0,
            'goal_difference' => 0,
            'fair_play_points' => null,
            'points' => 0,
        ]])->all();

        foreach ($matches as $match) {
            if ($match->home_score === null || $match->away_score === null) {
                continue;
            }

            $this->applyMatch($rows, $match, $pointsForWin);
        }

        return collect($rows)
            ->map(function (array $row): array {
                $row['goal_difference'] = $row['goals_for'] - $row['goals_against'];

                return $row;
            })
            ->sortBy([
                ['team.group_name', 'asc'],
                ['points', 'desc'],
                ['goal_difference', 'desc'],
                ['goals_for', 'desc'],
                ['team.name', 'asc'],
            ])
            ->values()
            ->groupBy(fn (array $row) => $row['team']->group_name ?: 'Geral');
    }

    private function applyMatch(array &$rows, GameMatch $match, int $pointsForWin): void
    {
        $home = &$rows[$match->home_team_id];
        $away = &$rows[$match->away_team_id];

        $home['played']++;
        $away['played']++;
        $home['goals_for'] += $match->home_score;
        $home['goals_against'] += $match->away_score;
        $away['goals_for'] += $match->away_score;
        $away['goals_against'] += $match->home_score;

        if ($match->home_score > $match->away_score) {
            $home['wins']++;
            $home['points'] += $pointsForWin;
            $away['losses']++;

            return;
        }

        if ($match->home_score < $match->away_score) {
            $away['wins']++;
            $away['points'] += $pointsForWin;
            $home['losses']++;

            return;
        }

        $home['draws']++;
        $away['draws']++;
        $home['points']++;
        $away['points']++;
    }

    private function pointsForWin(Competition $competition): int
    {
        $points = $competition->metadata['format']['points_for_win'] ?? null;

        if (is_numeric($points) && (int) $points > 0) {
            return (int) $points;
        }

        return 3;
    }
}
