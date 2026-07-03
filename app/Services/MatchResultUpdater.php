<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

class MatchResultUpdater
{
    public function update(GameMatch $match, ?int $homeScore, ?int $awayScore, string $source = 'manual match editor'): GameMatch
    {
        if (($homeScore === null) !== ($awayScore === null)) {
            throw new \InvalidArgumentException('Informe os dois placares ou deixe ambos em branco.');
        }

        return DB::transaction(function () use ($match, $homeScore, $awayScore, $source): GameMatch {
            $match->loadMissing(['homeTeam', 'awayTeam']);
            $oldResult = $this->resultSnapshot($match);
            $newStatus = $homeScore === null ? 'scheduled' : 'finished';

            $match->update([
                'status' => $newStatus,
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'metadata' => [
                    ...($match->metadata ?? []),
                    'score_source' => $source,
                ],
            ]);

            $newResult = $this->resultSnapshot($match->refresh());

            if ($match->stage === 'group') {
                $this->syncManualStandings($match->homeTeam, $match->awayTeam, $oldResult, $newResult);
            }

            return $match;
        });
    }

    private function resultSnapshot(?GameMatch $match): ?array
    {
        if (! $match || $match->status !== 'finished' || $match->home_score === null || $match->away_score === null) {
            return null;
        }

        return [
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
        ];
    }

    private function syncManualStandings(Team $home, Team $away, ?array $oldResult, ?array $newResult): void
    {
        if (! $this->hasManualStanding($home) || ! $this->hasManualStanding($away)) {
            return;
        }

        if ($oldResult) {
            $this->applyStandingResult($home, $away, $oldResult['home_score'], $oldResult['away_score'], -1);
        }

        if ($newResult) {
            $this->applyStandingResult($home, $away, $newResult['home_score'], $newResult['away_score'], 1);
        }
    }

    private function hasManualStanding(Team $team): bool
    {
        return is_array($team->metadata) && isset($team->metadata['standing']) && is_array($team->metadata['standing']);
    }

    private function applyStandingResult(Team $home, Team $away, int $homeScore, int $awayScore, int $direction): void
    {
        $homeMetadata = $home->metadata;
        $awayMetadata = $away->metadata;
        $homeStanding = $homeMetadata['standing'];
        $awayStanding = $awayMetadata['standing'];

        $homeStanding['played'] += $direction;
        $awayStanding['played'] += $direction;
        $homeStanding['goals_for'] += $homeScore * $direction;
        $homeStanding['goals_against'] += $awayScore * $direction;
        $awayStanding['goals_for'] += $awayScore * $direction;
        $awayStanding['goals_against'] += $homeScore * $direction;
        $homeStanding['goal_difference'] = $homeStanding['goals_for'] - $homeStanding['goals_against'];
        $awayStanding['goal_difference'] = $awayStanding['goals_for'] - $awayStanding['goals_against'];

        if ($homeScore > $awayScore) {
            $homeStanding['wins'] += $direction;
            $homeStanding['points'] += 3 * $direction;
            $awayStanding['losses'] += $direction;
        } elseif ($homeScore < $awayScore) {
            $awayStanding['wins'] += $direction;
            $awayStanding['points'] += 3 * $direction;
            $homeStanding['losses'] += $direction;
        } else {
            $homeStanding['draws'] += $direction;
            $awayStanding['draws'] += $direction;
            $homeStanding['points'] += $direction;
            $awayStanding['points'] += $direction;
        }

        $homeMetadata['standing'] = $homeStanding;
        $awayMetadata['standing'] = $awayStanding;

        $home->update(['metadata' => $homeMetadata]);
        $away->update(['metadata' => $awayMetadata]);
    }
}
