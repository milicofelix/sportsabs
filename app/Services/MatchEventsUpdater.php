<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\Player;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MatchEventsUpdater
{
    /**
     * @param  array<int, array{player_id:int, goals:int, assists:int}>  $entries
     */
    public function update(GameMatch $match, array $entries): void
    {
        $match->loadMissing(['homeTeam.players', 'awayTeam.players']);

        if ($match->status !== 'finished' || $match->home_score === null || $match->away_score === null) {
            throw new InvalidArgumentException('Salve o placar antes de cadastrar gols e assistencias.');
        }

        $players = $match->homeTeam->players
            ->merge($match->awayTeam->players)
            ->keyBy('id');
        $normalized = $this->normalizeEntries($entries, $players);
        $this->assertTotalsMatchScore($match, $normalized, $players);

        DB::transaction(function () use ($match, $normalized, $players): void {
            $match->events()->where('type', 'goal')->delete();

            foreach ([$match->home_team_id, $match->away_team_id] as $teamId) {
                $scorers = $this->expandedPlayers($normalized, $players, $teamId, 'goals');
                $assists = $this->expandedPlayers($normalized, $players, $teamId, 'assists');

                foreach ($scorers as $scorer) {
                    $assist = $this->shiftAssist($assists, $scorer);

                    $match->events()->create([
                        'team_id' => $teamId,
                        'player_id' => $scorer->id,
                        'type' => 'goal',
                        'minute' => null,
                        'player_name' => $scorer->name,
                        'metadata' => [
                            'assist' => $assist?->name,
                            'assist_player_id' => $assist?->id,
                            'source' => 'manual_event_editor',
                        ],
                    ]);
                }
            }
        });
    }

    /**
     * @param  array<int, array{player_id:int, goals:int, assists:int}>  $entries
     * @param  \Illuminate\Support\Collection<int, Player>  $players
     * @return array<int, array{player_id:int, goals:int, assists:int}>
     */
    private function normalizeEntries(array $entries, $players): array
    {
        $normalized = [];

        foreach ($entries as $entry) {
            $playerId = (int) ($entry['player_id'] ?? 0);

            if (! $players->has($playerId)) {
                throw new InvalidArgumentException('Jogador invalido para esta partida.');
            }

            $goals = max(0, (int) ($entry['goals'] ?? 0));
            $assists = max(0, (int) ($entry['assists'] ?? 0));

            if ($goals === 0 && $assists === 0) {
                continue;
            }

            $normalized[$playerId] = [
                'player_id' => $playerId,
                'goals' => ($normalized[$playerId]['goals'] ?? 0) + $goals,
                'assists' => ($normalized[$playerId]['assists'] ?? 0) + $assists,
            ];
        }

        return array_values($normalized);
    }

    /**
     * @param  array<int, array{player_id:int, goals:int, assists:int}>  $entries
     * @param  \Illuminate\Support\Collection<int, Player>  $players
     */
    private function assertTotalsMatchScore(GameMatch $match, array $entries, $players): void
    {
        $homeGoals = $this->sumTeamStat($entries, $players, $match->home_team_id, 'goals');
        $awayGoals = $this->sumTeamStat($entries, $players, $match->away_team_id, 'goals');
        $homeAssists = $this->sumTeamStat($entries, $players, $match->home_team_id, 'assists');
        $awayAssists = $this->sumTeamStat($entries, $players, $match->away_team_id, 'assists');

        if ($homeGoals !== $match->home_score || $awayGoals !== $match->away_score) {
            throw new InvalidArgumentException('A soma dos gols por jogador precisa bater com o placar salvo.');
        }

        if ($homeAssists > $homeGoals || $awayAssists > $awayGoals) {
            throw new InvalidArgumentException('Assistencias nao podem ser maiores que os gols do time.');
        }
    }

    /**
     * @param  array<int, array{player_id:int, goals:int, assists:int}>  $entries
     * @param  \Illuminate\Support\Collection<int, Player>  $players
     */
    private function sumTeamStat(array $entries, $players, int $teamId, string $field): int
    {
        return collect($entries)
            ->filter(fn (array $entry): bool => $players[$entry['player_id']]->team_id === $teamId)
            ->sum($field);
    }

    /**
     * @param  array<int, array{player_id:int, goals:int, assists:int}>  $entries
     * @param  \Illuminate\Support\Collection<int, Player>  $players
     * @return array<int, Player>
     */
    private function expandedPlayers(array $entries, $players, int $teamId, string $field): array
    {
        $expanded = [];

        foreach ($entries as $entry) {
            $player = $players[$entry['player_id']];

            if ($player->team_id !== $teamId) {
                continue;
            }

            for ($i = 0; $i < $entry[$field]; $i++) {
                $expanded[] = $player;
            }
        }

        return $expanded;
    }

    /**
     * @param  array<int, Player>  $assists
     */
    private function shiftAssist(array &$assists, Player $scorer): ?Player
    {
        foreach ($assists as $index => $assist) {
            if ($assist->id === $scorer->id) {
                continue;
            }

            unset($assists[$index]);

            return $assist;
        }

        return null;
    }
}
