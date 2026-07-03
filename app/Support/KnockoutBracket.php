<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class KnockoutBracket
{
    public function __construct(
        private readonly StandingsPayload $standingsPayload,
    ) {
    }

    public function forCompetition(Competition $competition): array
    {
        $standings = $this->standingsPayload->forCompetition($competition);
        $definitions = $this->definitionsForCompetition($competition);
        $storedMatches = $competition->matches()
            ->whereIn('stage', ['round_of_32', 'round_of_16', 'quarter_final', 'semi_final', 'third_place', 'final'])
            ->with(['homeTeam.players', 'awayTeam.players', 'events'])
            ->get()
            ->keyBy(fn (GameMatch $match) => $match->metadata['bracket_code'] ?? $match->slug);
        $losers = [];
        $winners = [];
        $matches = [];
        $thirdPlaceAllocation = $this->thirdPlaceAllocation($standings, $definitions);

        foreach ($definitions as $definition) {
            $stored = $storedMatches->get($definition['code'])
                ?? (isset($definition['stored_slug']) ? $storedMatches->get($definition['stored_slug']) : null);
            $home = $this->resolveSlot($definition['home'], $standings, $winners, $losers, $definition, $thirdPlaceAllocation);
            $away = $this->resolveSlot($definition['away'], $standings, $winners, $losers, $definition, $thirdPlaceAllocation);

            if ($stored) {
                $home = $this->teamPayload($stored->homeTeam);
                $away = $this->teamPayload($stored->awayTeam);
            }

            $match = [
                ...$definition,
                'home' => $home,
                'away' => $away,
                'home_score' => $stored?->home_score,
                'away_score' => $stored?->away_score,
                'home_penalty_score' => $stored?->metadata['penalty_score']['home'] ?? null,
                'away_penalty_score' => $stored?->metadata['penalty_score']['away'] ?? null,
                'stored_slug' => $stored?->slug,
                'home_players' => $stored ? $this->playersPayload($stored->homeTeam) : [],
                'away_players' => $stored ? $this->playersPayload($stored->awayTeam) : [],
                'event_stats' => $stored ? $this->eventStats($stored) : [],
                'status' => $stored?->status ?? 'scheduled',
            ];

            $winner = $this->winnerFrom($match);

            if ($winner) {
                $winners[$definition['code']] = $winner;
            }

            $loser = $this->loserFrom($match);

            if ($loser) {
                $losers[$definition['code']] = $loser;
            }

            $matches[$definition['code']] = $match;
        }

        return [
            'rounds' => collect($matches)
                ->groupBy('round')
                ->map(fn (Collection $roundMatches, string $round) => [
                    'key' => $round,
                    'label' => $this->roundLabel($round),
                    'matches' => $roundMatches->values()->all(),
                ])
                ->values()
                ->all(),
            'matches' => array_values($matches),
        ];
    }

    public function updateResult(Competition $competition, string $code, int $homeScore, int $awayScore, ?int $homePenaltyScore = null, ?int $awayPenaltyScore = null): void
    {
        $payload = $this->forCompetition($competition);
        $match = collect($payload['matches'])->firstWhere('code', $code);

        if (! $match || ! $match['home'] || ! $match['away']) {
            throw new \InvalidArgumentException('Jogo ainda nao tem participantes definidos.');
        }

        if ($homeScore === $awayScore && ($homePenaltyScore === null || $awayPenaltyScore === null)) {
            throw new \InvalidArgumentException('Informe o placar dos penaltis para jogos empatados no mata-mata.');
        }

        if ($homeScore === $awayScore && $homePenaltyScore === $awayPenaltyScore) {
            throw new \InvalidArgumentException('Mata-mata precisa de um vencedor nos penaltis.');
        }

        $home = Team::query()
            ->where('competition_id', $competition->id)
            ->where('slug', $match['home']['slug'])
            ->firstOrFail();
        $away = Team::query()
            ->where('competition_id', $competition->id)
            ->where('slug', $match['away']['slug'])
            ->firstOrFail();

        $this->deleteDependentMatches($competition, $code);

        GameMatch::query()->updateOrCreate(
            [
                'competition_id' => $competition->id,
                'slug' => $match['stored_slug'] ?? Str::slug('knockout-'.$code),
            ],
            [
                'home_team_id' => $home->id,
                'away_team_id' => $away->id,
                'stage' => $match['stage'],
                'group_name' => null,
                'starts_at' => $match['starts_at'],
                'venue' => $match['venue'] ?? null,
                'status' => 'finished',
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'metadata' => [
                    'bracket_code' => $code,
                    'penalty_score' => $homeScore === $awayScore ? [
                        'home' => $homePenaltyScore,
                        'away' => $awayPenaltyScore,
                    ] : null,
                    'source' => 'manual knockout editor',
                ],
            ],
        );
    }

    private function deleteDependentMatches(Competition $competition, string $code): void
    {
        $dependentCodes = collect($this->definitionsForCompetition($competition))
            ->filter(fn (array $definition) => in_array('W'.substr($code, 1), [$definition['home'], $definition['away']], true)
                || in_array('L'.substr($code, 1), [$definition['home'], $definition['away']], true))
            ->pluck('code')
            ->all();

        foreach ($dependentCodes as $dependentCode) {
            $this->deleteDependentMatches($competition, $dependentCode);
        }

        if ($dependentCodes === []) {
            return;
        }

        $competition->matches()
            ->whereIn('slug', collect($dependentCodes)->map(fn (string $dependentCode) => Str::slug('knockout-'.$dependentCode))->all())
            ->delete();
    }

    private function resolveSlot(string $slot, array $standings, array $winners, array $losers, array $definition, array $thirdPlaceAllocation): ?array
    {
        if (str_starts_with($slot, 'W')) {
            return $winners['J'.substr($slot, 1)] ?? null;
        }

        if (str_starts_with($slot, 'L')) {
            return $losers['J'.substr($slot, 1)] ?? null;
        }

        if (preg_match('/^([12])([A-L])$/', $slot, $matches)) {
            return $this->resolveGroupPositionSlot((int) $matches[1], $matches[2], $standings);
        }

        if (preg_match('/^3([A-L]+)$/', $slot, $matches)) {
            return $this->resolveThirdPlaceSlot($matches[1], $standings, $definition, $thirdPlaceAllocation);
        }

        return null;
    }

    private function playersPayload(Team $team): array
    {
        return $team->players
            ->filter(fn ($player) => $player->position !== 'Treinador')
            ->sortBy([
                fn ($player) => match ($player->position) {
                    'Goleiro', 'Goleiros' => 1,
                    'Defensor', 'Defensores' => 2,
                    'Meio-campista', 'Meias' => 3,
                    'Atacante', 'Atacantes' => 4,
                    default => 5,
                },
                fn ($player) => $player->shirt_number ?? 99,
                fn ($player) => $player->name,
            ])
            ->values()
            ->map(fn ($player) => [
                'id' => $player->id,
                'name' => $player->name,
                'position' => $player->position,
                'shirt_number' => $player->shirt_number,
            ])
            ->all();
    }

    private function eventStats(GameMatch $match): array
    {
        $players = $match->homeTeam->players
            ->merge($match->awayTeam->players)
            ->keyBy('id');
        $stats = [];

        foreach ($match->events->where('type', 'goal') as $event) {
            if ($event->player_id) {
                $stats[$event->player_id] ??= ['goals' => 0, 'assists' => 0];
                $stats[$event->player_id]['goals']++;
            }

            $assistPlayerId = $event->metadata['assist_player_id'] ?? null;

            if (! $assistPlayerId && isset($event->metadata['assist'])) {
                $assistPlayerId = $players
                    ->first(fn ($player) => mb_strtolower($player->name) === mb_strtolower($event->metadata['assist']))
                    ?->id;
            }

            if ($assistPlayerId) {
                $stats[$assistPlayerId] ??= ['goals' => 0, 'assists' => 0];
                $stats[$assistPlayerId]['assists']++;
            }
        }

        return $stats;
    }

    private function resolveGroupPositionSlot(int $position, string $group, array $standings): ?array
    {
        $groupRows = $standings['Grupo '.$group] ?? [];

        if (count($groupRows) < 4) {
            return null;
        }

        if ($this->isGroupComplete($groupRows)) {
            return $groupRows[$position - 1]['team'] ?? null;
        }

        if ($position === 1 && $this->isEarlyGroupWinner($groupRows[0] ?? null)) {
            return $groupRows[0]['team'];
        }

        return null;
    }

    private function isGroupComplete(array $groupRows): bool
    {
        return ! collect($groupRows)->contains(fn (array $row) => ($row['played'] ?? 0) < 3);
    }

    private function isEarlyGroupWinner(?array $leader): bool
    {
        if (! $leader) {
            return false;
        }

        return ($leader['played'] ?? 0) >= 2 && ($leader['points'] ?? 0) >= 6;
    }

    private function resolveThirdPlaceSlot(string $groups, array $standings, array $definition, array $thirdPlaceAllocation): ?array
    {
        $candidates = collect(str_split($groups))
            ->map(fn (string $group) => $standings['Grupo '.$group][2] ?? null)
            ->filter()
            ->values();

        if ($candidates->count() !== strlen($groups) || $candidates->contains(fn (array $row) => ($row['played'] ?? 0) < 3)) {
            return null;
        }

        $winnerSlot = $definition['home'];
        $allocatedGroup = $thirdPlaceAllocation[$winnerSlot] ?? null;

        if ($allocatedGroup && str_contains($groups, $allocatedGroup)) {
            return $standings['Grupo '.$allocatedGroup][2]['team'] ?? null;
        }

        return $this->bestThirdPlaceCandidate($candidates);
    }

    private function thirdPlaceAllocation(array $standings, array $definitions): array
    {
        $groups = collect($standings)
            ->map(fn (array $rows, string $groupName) => [
                'group' => str_replace('Grupo ', '', $groupName),
                'row' => $rows[2] ?? null,
            ])
            ->filter(fn (array $group) => ($group['row']['qualification_status'] ?? null) === 'third_qualified')
            ->pluck('group')
            ->sort()
            ->values()
            ->implode('');

        return $this->officialThirdPlaceAllocationMap()[$groups]
            ?? $this->fallbackThirdPlaceAllocation($standings, $groups, $definitions);
    }

    private function fallbackThirdPlaceAllocation(array $standings, string $qualifiedGroups, array $definitions): array
    {
        if (strlen($qualifiedGroups) !== 8) {
            return [];
        }

        $definitions = collect($definitions)
            ->filter(fn (array $definition) => preg_match('/^1[A-L]$/', $definition['home']) && preg_match('/^3([A-L]+)$/', $definition['away']))
            ->mapWithKeys(fn (array $definition) => [
                $definition['home'] => collect(str_split(substr($definition['away'], 1)))
                    ->intersect(str_split($qualifiedGroups))
                    ->values()
                    ->all(),
            ])
            ->all();

        return $this->solveThirdPlaceAllocation($definitions);
    }

    private function solveThirdPlaceAllocation(array $definitions, array $used = [], array $allocation = []): array
    {
        if ($definitions === []) {
            return $allocation;
        }

        uasort($definitions, fn (array $left, array $right) => count(array_diff($left, $used)) <=> count(array_diff($right, $used)));
        $winnerSlot = array_key_first($definitions);
        $candidates = array_values(array_diff($definitions[$winnerSlot], $used));
        unset($definitions[$winnerSlot]);

        foreach ($candidates as $group) {
            $resolved = $this->solveThirdPlaceAllocation(
                $definitions,
                [...$used, $group],
                [...$allocation, $winnerSlot => $group],
            );

            if ($resolved !== []) {
                return $resolved;
            }
        }

        return [];
    }

    private function officialThirdPlaceAllocationMap(): array
    {
        return [
            'ABCD' => [
                '1A' => 'C',
                '1B' => 'D',
                '1C' => 'A',
                '1D' => 'B',
            ],
            'ABCE' => [
                '1A' => 'C',
                '1B' => 'A',
                '1C' => 'B',
                '1D' => 'E',
            ],
            'ABCF' => [
                '1A' => 'C',
                '1B' => 'A',
                '1C' => 'B',
                '1D' => 'F',
            ],
            'ABDE' => [
                '1A' => 'D',
                '1B' => 'A',
                '1C' => 'B',
                '1D' => 'E',
            ],
            'ABDF' => [
                '1A' => 'D',
                '1B' => 'A',
                '1C' => 'B',
                '1D' => 'F',
            ],
            'ABEF' => [
                '1A' => 'E',
                '1B' => 'A',
                '1C' => 'B',
                '1D' => 'F',
            ],
            'ACDE' => [
                '1A' => 'C',
                '1B' => 'D',
                '1C' => 'A',
                '1D' => 'E',
            ],
            'ACDF' => [
                '1A' => 'C',
                '1B' => 'D',
                '1C' => 'A',
                '1D' => 'F',
            ],
            'ACEF' => [
                '1A' => 'C',
                '1B' => 'A',
                '1C' => 'F',
                '1D' => 'E',
            ],
            'ADEF' => [
                '1A' => 'D',
                '1B' => 'A',
                '1C' => 'F',
                '1D' => 'E',
            ],
            'BCDE' => [
                '1A' => 'C',
                '1B' => 'D',
                '1C' => 'B',
                '1D' => 'E',
            ],
            'BCDF' => [
                '1A' => 'C',
                '1B' => 'D',
                '1C' => 'B',
                '1D' => 'F',
            ],
            'BCEF' => [
                '1A' => 'E',
                '1B' => 'C',
                '1C' => 'B',
                '1D' => 'F',
            ],
            'BDEF' => [
                '1A' => 'E',
                '1B' => 'D',
                '1C' => 'B',
                '1D' => 'F',
            ],
            'CDEF' => [
                '1A' => 'C',
                '1B' => 'D',
                '1C' => 'F',
                '1D' => 'E',
            ],
            'BDEFIJKL' => [
                '1A' => 'E',
                '1B' => 'J',
                '1D' => 'B',
                '1E' => 'D',
                '1G' => 'I',
                '1I' => 'F',
                '1K' => 'L',
                '1L' => 'K',
            ],
            'BDEFGIKL' => [
                '1A' => 'E',
                '1B' => 'G',
                '1D' => 'B',
                '1E' => 'D',
                '1G' => 'I',
                '1I' => 'F',
                '1K' => 'L',
                '1L' => 'K',
            ],
        ];
    }

    private function bestThirdPlaceCandidate(Collection $candidates): ?array
    {
        return $candidates
            ->sortByDesc(fn (array $row) => [
                $row['points'],
                $row['goal_difference'],
                $row['goals_for'],
                $row['fair_play_points'] ?? 0,
            ])
            ->values()
            ->first()['team'] ?? null;
    }

    private function winnerFrom(array $match): ?array
    {
        if ($match['status'] !== 'finished' || $match['home_score'] === null || $match['away_score'] === null) {
            return null;
        }

        if ($match['home_score'] === $match['away_score']) {
            if (($match['home_penalty_score'] ?? null) === null || ($match['away_penalty_score'] ?? null) === null) {
                return null;
            }

            return $match['home_penalty_score'] > $match['away_penalty_score'] ? $match['home'] : $match['away'];
        }

        return $match['home_score'] > $match['away_score'] ? $match['home'] : $match['away'];
    }

    private function loserFrom(array $match): ?array
    {
        if ($match['status'] !== 'finished' || $match['home_score'] === null || $match['away_score'] === null) {
            return null;
        }

        if ($match['home_score'] === $match['away_score']) {
            if (($match['home_penalty_score'] ?? null) === null || ($match['away_penalty_score'] ?? null) === null) {
                return null;
            }

            return $match['home_penalty_score'] > $match['away_penalty_score'] ? $match['away'] : $match['home'];
        }

        return $match['home_score'] > $match['away_score'] ? $match['away'] : $match['home'];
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

    private function roundLabel(string $round): string
    {
        return [
            'round_of_32' => 'Segundas de final',
            'round_of_16' => 'Oitavas de final',
            'quarter_final' => 'Quartas de final',
            'semi_final' => 'Semifinal',
            'third_place' => 'Decisao do 3º lugar',
            'final' => 'Final',
        ][$round] ?? $round;
    }

    private function definitionsForCompetition(Competition $competition): array
    {
        if ((int) $competition->season === 1994 || str_contains($competition->slug, '1994')) {
            return $this->worldCup1994Definitions();
        }

        if ((int) $competition->season === 1990 || str_contains($competition->slug, '1990')) {
            return $this->worldCup1990Definitions();
        }

        if ((int) $competition->season === 1998 || str_contains($competition->slug, '1998')) {
            return $this->worldCup1998Definitions();
        }

        if ((int) $competition->season === 2002 || str_contains($competition->slug, '2002')) {
            return $this->worldCup2002Definitions();
        }

        if ((int) $competition->season === 2006 || str_contains($competition->slug, '2006')) {
            return $this->worldCup2006Definitions();
        }

        if ((int) $competition->season === 2010 || str_contains($competition->slug, '2010')) {
            return $this->worldCup2010Definitions();
        }

        if ((int) $competition->season === 2014 || str_contains($competition->slug, '2014')) {
            return $this->worldCup2014Definitions();
        }

        if ((int) $competition->season === 2018 || str_contains($competition->slug, '2018')) {
            return $this->worldCup2018Definitions();
        }

        if ((int) $competition->season === 2022 || str_contains($competition->slug, '2022')) {
            return $this->worldCup2022Definitions();
        }

        return $this->worldCup2026Definitions();
    }

    private function worldCup1994Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'alemanha-belgica-1994-07-02', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '3ABF', 'starts_at' => '1994-07-02 14:00:00'],
            ['code' => 'J50', 'stored_slug' => 'espanha-suica-1994-07-02', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '2C', 'away' => '2A', 'starts_at' => '1994-07-02 05:30:00'],
            ['code' => 'J51', 'stored_slug' => 'arabia-saudita-suecia-1994-07-03', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '2F', 'away' => '2B', 'starts_at' => '1994-07-03 14:00:00'],
            ['code' => 'J52', 'stored_slug' => 'romenia-argentina-1994-07-03', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '3CDE', 'starts_at' => '1994-07-03 05:30:00'],
            ['code' => 'J53', 'stored_slug' => 'holanda-irlanda-1994-07-04', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '1994-07-04 13:00:00'],
            ['code' => 'J54', 'stored_slug' => 'brasil-eua-1994-07-04', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '3ACD', 'starts_at' => '1994-07-04 16:30:00'],
            ['code' => 'J55', 'stored_slug' => 'nigeria-italia-1994-07-05', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '3BEF', 'starts_at' => '1994-07-05 02:00:00'],
            ['code' => 'J56', 'stored_slug' => 'mexico-bulgaria-1994-07-05', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2D', 'starts_at' => '1994-07-05 05:30:00'],
            ['code' => 'J57', 'stored_slug' => 'italia-espanha-1994-07-09', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W55', 'away' => 'W50', 'starts_at' => '1994-07-09 13:00:00'],
            ['code' => 'J58', 'stored_slug' => 'holanda-brasil-1994-07-09', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W54', 'starts_at' => '1994-07-09 04:30:00'],
            ['code' => 'J59', 'stored_slug' => 'bulgaria-alemanha-1994-07-10', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W56', 'away' => 'W49', 'starts_at' => '1994-07-10 13:00:00'],
            ['code' => 'J60', 'stored_slug' => 'romenia-suecia-1994-07-10', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W52', 'away' => 'W51', 'starts_at' => '1994-07-10 16:30:00'],
            ['code' => 'J61', 'stored_slug' => 'bulgaria-italia-1994-07-13', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W59', 'away' => 'W57', 'starts_at' => '1994-07-13 05:00:00'],
            ['code' => 'J62', 'stored_slug' => 'suecia-brasil-1994-07-13', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W60', 'away' => 'W58', 'starts_at' => '1994-07-13 08:30:00'],
            ['code' => 'J63', 'stored_slug' => 'suecia-bulgaria-1994-07-16', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L62', 'away' => 'L61', 'starts_at' => '1994-07-16 16:30:00'],
            ['code' => 'J64', 'stored_slug' => 'brasil-italia-1994-07-17', 'round' => 'final', 'stage' => 'final', 'home' => 'W62', 'away' => 'W61', 'starts_at' => '1994-07-17 16:30:00'],
        ];
    }

    private function worldCup1990Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'camaroes-colombia-1990-06-23', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '3ACD', 'starts_at' => '1990-06-23 12:00:00'],
            ['code' => 'J50', 'stored_slug' => 'tchecoslovaquia-costa-rica-1990-06-23', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '2A', 'away' => '2C', 'starts_at' => '1990-06-23 16:00:00'],
            ['code' => 'J51', 'stored_slug' => 'brasil-argentina-1990-06-24', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '3ABF', 'starts_at' => '1990-06-24 12:00:00'],
            ['code' => 'J52', 'stored_slug' => 'alemanha-ocidental-holanda-1990-06-24', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '3BEF', 'starts_at' => '1990-06-24 16:00:00'],
            ['code' => 'J53', 'stored_slug' => 'irlanda-romenia-1990-06-25', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '2F', 'away' => '2B', 'starts_at' => '1990-06-25 12:00:00'],
            ['code' => 'J54', 'stored_slug' => 'italia-uruguai-1990-06-25', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '3CDE', 'starts_at' => '1990-06-25 16:00:00'],
            ['code' => 'J55', 'stored_slug' => 'espanha-iugoslavia-1990-06-26', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2D', 'starts_at' => '1990-06-26 12:00:00'],
            ['code' => 'J56', 'stored_slug' => 'inglaterra-belgica-1990-06-26', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '1990-06-26 16:00:00'],
            ['code' => 'J57', 'stored_slug' => 'argentina-iugoslavia-1990-06-30', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W51', 'away' => 'W55', 'starts_at' => '1990-06-30 12:00:00'],
            ['code' => 'J58', 'stored_slug' => 'irlanda-italia-1990-06-30', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W54', 'starts_at' => '1990-06-30 16:00:00'],
            ['code' => 'J59', 'stored_slug' => 'tchecoslovaquia-alemanha-ocidental-1990-07-01', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W50', 'away' => 'W52', 'starts_at' => '1990-07-01 12:00:00'],
            ['code' => 'J60', 'stored_slug' => 'camaroes-inglaterra-1990-07-01', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W56', 'starts_at' => '1990-07-01 16:00:00'],
            ['code' => 'J61', 'stored_slug' => 'argentina-italia-1990-07-03', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W58', 'starts_at' => '1990-07-03 15:00:00'],
            ['code' => 'J62', 'stored_slug' => 'alemanha-ocidental-inglaterra-1990-07-04', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W59', 'away' => 'W60', 'starts_at' => '1990-07-04 15:00:00'],
            ['code' => 'J63', 'stored_slug' => 'italia-inglaterra-1990-07-07', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '1990-07-07 15:00:00'],
            ['code' => 'J64', 'stored_slug' => 'alemanha-ocidental-argentina-1990-07-08', 'round' => 'final', 'stage' => 'final', 'home' => 'W62', 'away' => 'W61', 'starts_at' => '1990-07-08 15:00:00'],
        ];
    }

    private function worldCup1998Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'italia-noruega-1998-06-27', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '2A', 'starts_at' => '1998-06-27 11:30:00'],
            ['code' => 'J50', 'stored_slug' => 'brasil-chile-1998-06-27', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '2B', 'starts_at' => '1998-06-27 16:00:00'],
            ['code' => 'J51', 'stored_slug' => 'franca-paraguai-1998-06-28', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '2D', 'starts_at' => '1998-06-28 11:30:00'],
            ['code' => 'J52', 'stored_slug' => 'nigeria-dinamarca-1998-06-28', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '2C', 'starts_at' => '1998-06-28 16:00:00'],
            ['code' => 'J53', 'stored_slug' => 'alemanha-mexico-1998-06-29', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '1998-06-29 11:30:00'],
            ['code' => 'J54', 'stored_slug' => 'holanda-iugoslavia-1998-06-29', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2F', 'starts_at' => '1998-06-29 16:00:00'],
            ['code' => 'J55', 'stored_slug' => 'romenia-croacia-1998-06-30', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1G', 'away' => '2H', 'starts_at' => '1998-06-30 11:30:00'],
            ['code' => 'J56', 'stored_slug' => 'argentina-inglaterra-1998-06-30', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1H', 'away' => '2G', 'starts_at' => '1998-06-30 16:00:00'],
            ['code' => 'J57', 'stored_slug' => 'italia-franca-1998-07-03', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W51', 'starts_at' => '1998-07-03 11:30:00'],
            ['code' => 'J58', 'stored_slug' => 'brasil-dinamarca-1998-07-03', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W50', 'away' => 'W52', 'starts_at' => '1998-07-03 16:00:00'],
            ['code' => 'J59', 'stored_slug' => 'holanda-argentina-1998-07-04', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W54', 'away' => 'W56', 'starts_at' => '1998-07-04 11:30:00'],
            ['code' => 'J60', 'stored_slug' => 'alemanha-croacia-1998-07-04', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W55', 'starts_at' => '1998-07-04 16:00:00'],
            ['code' => 'J61', 'stored_slug' => 'brasil-holanda-1998-07-07', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W58', 'away' => 'W59', 'starts_at' => '1998-07-07 16:00:00'],
            ['code' => 'J62', 'stored_slug' => 'franca-croacia-1998-07-08', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W60', 'starts_at' => '1998-07-08 16:00:00'],
            ['code' => 'J63', 'stored_slug' => 'holanda-croacia-1998-07-11', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '1998-07-11 16:00:00'],
            ['code' => 'J64', 'stored_slug' => 'brasil-franca-1998-07-12', 'round' => 'final', 'stage' => 'final', 'home' => 'W61', 'away' => 'W62', 'starts_at' => '1998-07-12 16:00:00'],
        ];
    }

    private function worldCup2002Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'alemanha-paraguai-2002-06-15', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2B', 'starts_at' => '2002-06-15 03:30:00'],
            ['code' => 'J50', 'stored_slug' => 'dinamarca-inglaterra-2002-06-15', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '2F', 'starts_at' => '2002-06-15 08:30:00'],
            ['code' => 'J51', 'stored_slug' => 'suecia-senegal-2002-06-16', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2A', 'starts_at' => '2002-06-16 03:30:00'],
            ['code' => 'J52', 'stored_slug' => 'espanha-irlanda-2002-06-16', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '2E', 'starts_at' => '2002-06-16 08:30:00'],
            ['code' => 'J53', 'stored_slug' => 'mexico-eua-2002-06-17', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1G', 'away' => '2D', 'starts_at' => '2002-06-17 03:30:00'],
            ['code' => 'J54', 'stored_slug' => 'brasil-belgica-2002-06-17', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '2H', 'starts_at' => '2002-06-17 08:30:00'],
            ['code' => 'J55', 'stored_slug' => 'japao-turquia-2002-06-18', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1H', 'away' => '2C', 'starts_at' => '2002-06-18 03:30:00'],
            ['code' => 'J56', 'stored_slug' => 'republica-da-coreia-italia-2002-06-18', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '2G', 'starts_at' => '2002-06-18 08:30:00'],
            ['code' => 'J57', 'stored_slug' => 'inglaterra-brasil-2002-06-21', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W50', 'away' => 'W54', 'starts_at' => '2002-06-21 03:30:00'],
            ['code' => 'J58', 'stored_slug' => 'alemanha-eua-2002-06-21', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W53', 'starts_at' => '2002-06-21 08:30:00'],
            ['code' => 'J59', 'stored_slug' => 'espanha-republica-da-coreia-2002-06-22', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W52', 'away' => 'W56', 'starts_at' => '2002-06-22 03:30:00'],
            ['code' => 'J60', 'stored_slug' => 'senegal-turquia-2002-06-22', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W51', 'away' => 'W55', 'starts_at' => '2002-06-22 08:30:00'],
            ['code' => 'J61', 'stored_slug' => 'alemanha-republica-da-coreia-2002-06-25', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W58', 'away' => 'W59', 'starts_at' => '2002-06-25 08:30:00'],
            ['code' => 'J62', 'stored_slug' => 'brasil-turquia-2002-06-26', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W60', 'starts_at' => '2002-06-26 08:30:00'],
            ['code' => 'J63', 'stored_slug' => 'republica-da-coreia-turquia-2002-06-29', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '2002-06-29 08:00:00'],
            ['code' => 'J64', 'stored_slug' => 'alemanha-brasil-2002-06-30', 'round' => 'final', 'stage' => 'final', 'home' => 'W61', 'away' => 'W62', 'starts_at' => '2002-06-30 08:00:00'],
        ];
    }

    private function worldCup2006Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'alemanha-suecia-2006-06-24', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '2B', 'starts_at' => '2006-06-24 12:00:00'],
            ['code' => 'J50', 'stored_slug' => 'argentina-mexico-2006-06-24', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '2D', 'starts_at' => '2006-06-24 16:00:00'],
            ['code' => 'J51', 'stored_slug' => 'inglaterra-equador-2006-06-25', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '2A', 'starts_at' => '2006-06-25 12:00:00'],
            ['code' => 'J52', 'stored_slug' => 'portugal-holanda-2006-06-25', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '2C', 'starts_at' => '2006-06-25 16:00:00'],
            ['code' => 'J53', 'stored_slug' => 'italia-australia-2006-06-26', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2F', 'starts_at' => '2006-06-26 12:00:00'],
            ['code' => 'J54', 'stored_slug' => 'suica-ucrania-2006-06-26', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1G', 'away' => '2H', 'starts_at' => '2006-06-26 16:00:00'],
            ['code' => 'J55', 'stored_slug' => 'brasil-gana-2006-06-27', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '2006-06-27 12:00:00'],
            ['code' => 'J56', 'stored_slug' => 'espanha-franca-2006-06-27', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1H', 'away' => '2G', 'starts_at' => '2006-06-27 16:00:00'],
            ['code' => 'J57', 'stored_slug' => 'alemanha-argentina-2006-06-30', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W50', 'starts_at' => '2006-06-30 12:00:00'],
            ['code' => 'J58', 'stored_slug' => 'italia-ucrania-2006-06-30', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W54', 'starts_at' => '2006-06-30 16:00:00'],
            ['code' => 'J59', 'stored_slug' => 'inglaterra-portugal-2006-07-01', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W51', 'away' => 'W52', 'starts_at' => '2006-07-01 12:00:00'],
            ['code' => 'J60', 'stored_slug' => 'brasil-franca-2006-07-01', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W55', 'away' => 'W56', 'starts_at' => '2006-07-01 16:00:00'],
            ['code' => 'J61', 'stored_slug' => 'alemanha-italia-2006-07-04', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W58', 'starts_at' => '2006-07-04 16:00:00'],
            ['code' => 'J62', 'stored_slug' => 'portugal-franca-2006-07-05', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W59', 'away' => 'W60', 'starts_at' => '2006-07-05 16:00:00'],
            ['code' => 'J63', 'stored_slug' => 'alemanha-portugal-2006-07-08', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '2006-07-08 16:00:00'],
            ['code' => 'J64', 'stored_slug' => 'italia-franca-2006-07-09', 'round' => 'final', 'stage' => 'final', 'home' => 'W61', 'away' => 'W62', 'starts_at' => '2006-07-09 15:00:00'],
        ];
    }

    private function worldCup2010Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'uruguai-republica-da-coreia-2010-06-26', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '2B', 'starts_at' => '2010-06-26 11:00:00'],
            ['code' => 'J50', 'stored_slug' => 'eua-gana-2010-06-26', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '2D', 'starts_at' => '2010-06-26 15:30:00'],
            ['code' => 'J51', 'stored_slug' => 'alemanha-inglaterra-2010-06-27', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '2C', 'starts_at' => '2010-06-27 11:00:00'],
            ['code' => 'J52', 'stored_slug' => 'argentina-mexico-2010-06-27', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '2A', 'starts_at' => '2010-06-27 15:30:00'],
            ['code' => 'J53', 'stored_slug' => 'holanda-eslovaquia-2010-06-28', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2F', 'starts_at' => '2010-06-28 11:00:00'],
            ['code' => 'J54', 'stored_slug' => 'brasil-chile-2010-06-28', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1G', 'away' => '2H', 'starts_at' => '2010-06-28 15:30:00'],
            ['code' => 'J55', 'stored_slug' => 'paraguai-japao-2010-06-29', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '2010-06-29 11:00:00'],
            ['code' => 'J56', 'stored_slug' => 'espanha-portugal-2010-06-29', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1H', 'away' => '2G', 'starts_at' => '2010-06-29 15:30:00'],
            ['code' => 'J57', 'stored_slug' => 'holanda-brasil-2010-07-02', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W54', 'starts_at' => '2010-07-02 11:00:00'],
            ['code' => 'J58', 'stored_slug' => 'uruguai-gana-2010-07-02', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W50', 'starts_at' => '2010-07-02 15:30:00'],
            ['code' => 'J59', 'stored_slug' => 'argentina-alemanha-2010-07-03', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W51', 'away' => 'W52', 'starts_at' => '2010-07-03 11:00:00'],
            ['code' => 'J60', 'stored_slug' => 'paraguai-espanha-2010-07-03', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W55', 'away' => 'W56', 'starts_at' => '2010-07-03 15:30:00'],
            ['code' => 'J61', 'stored_slug' => 'uruguai-holanda-2010-07-06', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W58', 'starts_at' => '2010-07-06 15:30:00'],
            ['code' => 'J62', 'stored_slug' => 'alemanha-espanha-2010-07-07', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W59', 'away' => 'W60', 'starts_at' => '2010-07-07 15:30:00'],
            ['code' => 'J63', 'stored_slug' => 'uruguai-alemanha-2010-07-10', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '2010-07-10 15:30:00'],
            ['code' => 'J64', 'stored_slug' => 'holanda-espanha-2010-07-11', 'round' => 'final', 'stage' => 'final', 'home' => 'W61', 'away' => 'W62', 'starts_at' => '2010-07-11 15:30:00'],
        ];
    }

    private function worldCup2014Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'brasil-chile-2014-06-28', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '2B', 'starts_at' => '2014-06-28 13:00:00'],
            ['code' => 'J50', 'stored_slug' => 'colombia-uruguai-2014-06-28', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '2D', 'starts_at' => '2014-06-28 17:00:00'],
            ['code' => 'J51', 'stored_slug' => 'holanda-mexico-2014-06-29', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '2A', 'starts_at' => '2014-06-29 13:00:00'],
            ['code' => 'J52', 'stored_slug' => 'costa-rica-grecia-2014-06-29', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '2C', 'starts_at' => '2014-06-29 17:00:00'],
            ['code' => 'J53', 'stored_slug' => 'franca-nigeria-2014-06-30', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2F', 'starts_at' => '2014-06-30 13:00:00'],
            ['code' => 'J54', 'stored_slug' => 'alemanha-argelia-2014-06-30', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1G', 'away' => '2H', 'starts_at' => '2014-06-30 17:00:00'],
            ['code' => 'J55', 'stored_slug' => 'argentina-suica-2014-07-01', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '2014-07-01 13:00:00'],
            ['code' => 'J56', 'stored_slug' => 'belgica-eua-2014-07-01', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1H', 'away' => '2G', 'starts_at' => '2014-07-01 17:00:00'],
            ['code' => 'J57', 'stored_slug' => 'franca-alemanha-2014-07-04', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W54', 'starts_at' => '2014-07-04 13:00:00'],
            ['code' => 'J58', 'stored_slug' => 'brasil-colombia-2014-07-04', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W50', 'starts_at' => '2014-07-04 17:00:00'],
            ['code' => 'J59', 'stored_slug' => 'argentina-belgica-2014-07-05', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W55', 'away' => 'W56', 'starts_at' => '2014-07-05 13:00:00'],
            ['code' => 'J60', 'stored_slug' => 'holanda-costa-rica-2014-07-05', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W51', 'away' => 'W52', 'starts_at' => '2014-07-05 17:00:00'],
            ['code' => 'J61', 'stored_slug' => 'brasil-alemanha-2014-07-08', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W58', 'starts_at' => '2014-07-08 17:00:00'],
            ['code' => 'J62', 'stored_slug' => 'holanda-argentina-2014-07-09', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W59', 'away' => 'W60', 'starts_at' => '2014-07-09 17:00:00'],
            ['code' => 'J63', 'stored_slug' => 'brasil-holanda-2014-07-12', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '2014-07-12 17:00:00'],
            ['code' => 'J64', 'stored_slug' => 'alemanha-argentina-2014-07-13', 'round' => 'final', 'stage' => 'final', 'home' => 'W61', 'away' => 'W62', 'starts_at' => '2014-07-13 16:00:00'],
        ];
    }

    private function worldCup2018Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'franca-argentina-2018-06-30', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '2D', 'starts_at' => '2018-06-30 11:00:00'],
            ['code' => 'J50', 'stored_slug' => 'uruguai-portugal-2018-06-30', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '2B', 'starts_at' => '2018-06-30 15:00:00'],
            ['code' => 'J51', 'stored_slug' => 'espanha-russia-2018-07-01', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '2A', 'starts_at' => '2018-07-01 11:00:00'],
            ['code' => 'J52', 'stored_slug' => 'croacia-dinamarca-2018-07-01', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '2C', 'starts_at' => '2018-07-01 15:00:00'],
            ['code' => 'J53', 'stored_slug' => 'brasil-mexico-2018-07-02', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2F', 'starts_at' => '2018-07-02 12:00:00'],
            ['code' => 'J54', 'stored_slug' => 'belgica-japao-2018-07-02', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1G', 'away' => '2H', 'starts_at' => '2018-07-02 15:00:00'],
            ['code' => 'J55', 'stored_slug' => 'suecia-suica-2018-07-03', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '2018-07-03 11:00:00'],
            ['code' => 'J56', 'stored_slug' => 'colombia-inglaterra-2018-07-03', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1H', 'away' => '2G', 'starts_at' => '2018-07-03 15:00:00'],
            ['code' => 'J57', 'stored_slug' => 'uruguai-franca-2018-07-06', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W50', 'starts_at' => '2018-07-06 11:00:00'],
            ['code' => 'J58', 'stored_slug' => 'brasil-belgica-2018-07-06', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W54', 'starts_at' => '2018-07-06 15:00:00'],
            ['code' => 'J59', 'stored_slug' => 'suecia-inglaterra-2018-07-07', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W55', 'away' => 'W56', 'starts_at' => '2018-07-07 12:00:00'],
            ['code' => 'J60', 'stored_slug' => 'russia-croacia-2018-07-07', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W51', 'away' => 'W52', 'starts_at' => '2018-07-07 15:00:00'],
            ['code' => 'J61', 'stored_slug' => 'franca-belgica-2018-07-10', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W58', 'starts_at' => '2018-07-10 15:00:00'],
            ['code' => 'J62', 'stored_slug' => 'croacia-inglaterra-2018-07-11', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W59', 'away' => 'W60', 'starts_at' => '2018-07-11 15:00:00'],
            ['code' => 'J63', 'stored_slug' => 'belgica-inglaterra-2018-07-14', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '2018-07-14 11:00:00'],
            ['code' => 'J64', 'stored_slug' => 'franca-croacia-2018-07-15', 'round' => 'final', 'stage' => 'final', 'home' => 'W61', 'away' => 'W62', 'starts_at' => '2018-07-15 12:00:00'],
        ];
    }

    private function worldCup2022Definitions(): array
    {
        return [
            ['code' => 'J49', 'stored_slug' => 'holanda-eua-2022-12-03', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1A', 'away' => '2B', 'starts_at' => '2022-12-03 12:00:00'],
            ['code' => 'J50', 'stored_slug' => 'argentina-australia-2022-12-03', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1C', 'away' => '2D', 'starts_at' => '2022-12-03 16:00:00'],
            ['code' => 'J51', 'stored_slug' => 'inglaterra-senegal-2022-12-04', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1B', 'away' => '2A', 'starts_at' => '2022-12-04 16:00:00'],
            ['code' => 'J52', 'stored_slug' => 'franca-polonia-2022-12-04', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1D', 'away' => '2C', 'starts_at' => '2022-12-04 12:00:00'],
            ['code' => 'J53', 'stored_slug' => 'japao-croacia-2022-12-05', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1E', 'away' => '2F', 'starts_at' => '2022-12-05 12:00:00'],
            ['code' => 'J54', 'stored_slug' => 'brasil-republica-da-coreia-2022-12-05', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1G', 'away' => '2H', 'starts_at' => '2022-12-05 16:00:00'],
            ['code' => 'J55', 'stored_slug' => 'marrocos-espanha-2022-12-06', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1F', 'away' => '2E', 'starts_at' => '2022-12-06 12:00:00'],
            ['code' => 'J56', 'stored_slug' => 'portugal-suica-2022-12-06', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => '1H', 'away' => '2G', 'starts_at' => '2022-12-06 16:00:00'],
            ['code' => 'J57', 'stored_slug' => 'holanda-argentina-2022-12-09', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W49', 'away' => 'W50', 'starts_at' => '2022-12-09 16:00:00'],
            ['code' => 'J58', 'stored_slug' => 'croacia-brasil-2022-12-09', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W53', 'away' => 'W54', 'starts_at' => '2022-12-09 12:00:00'],
            ['code' => 'J59', 'stored_slug' => 'marrocos-portugal-2022-12-10', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W55', 'away' => 'W56', 'starts_at' => '2022-12-10 12:00:00'],
            ['code' => 'J60', 'stored_slug' => 'inglaterra-franca-2022-12-10', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W51', 'away' => 'W52', 'starts_at' => '2022-12-10 16:00:00'],
            ['code' => 'J61', 'stored_slug' => 'argentina-croacia-2022-12-13', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W57', 'away' => 'W58', 'starts_at' => '2022-12-13 16:00:00'],
            ['code' => 'J62', 'stored_slug' => 'franca-marrocos-2022-12-14', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W59', 'away' => 'W60', 'starts_at' => '2022-12-14 16:00:00'],
            ['code' => 'J63', 'stored_slug' => 'croacia-marrocos-2022-12-17', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L61', 'away' => 'L62', 'starts_at' => '2022-12-17 12:00:00'],
            ['code' => 'J64', 'stored_slug' => 'argentina-franca-2022-12-18', 'round' => 'final', 'stage' => 'final', 'home' => 'W61', 'away' => 'W62', 'starts_at' => '2022-12-18 12:00:00'],
        ];
    }

    private function worldCup2026Definitions(): array
    {
        return [
            ['code' => 'J73', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '2A', 'away' => '2B', 'starts_at' => '2026-06-28 16:00:00'],
            ['code' => 'J74', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1E', 'away' => '3ABCDF', 'starts_at' => '2026-06-29 17:30:00'],
            ['code' => 'J75', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1F', 'away' => '2C', 'starts_at' => '2026-06-29 22:00:00'],
            ['code' => 'J76', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1C', 'away' => '2F', 'starts_at' => '2026-06-29 14:00:00'],
            ['code' => 'J77', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1I', 'away' => '3CDFGH', 'starts_at' => '2026-06-30 18:00:00'],
            ['code' => 'J78', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '2E', 'away' => '2I', 'starts_at' => '2026-06-30 14:00:00'],
            ['code' => 'J79', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1A', 'away' => '3CEFHI', 'starts_at' => '2026-06-30 22:00:00'],
            ['code' => 'J80', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1L', 'away' => '3EHIJK', 'starts_at' => '2026-07-01 13:00:00'],
            ['code' => 'J81', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1D', 'away' => '3BEFIJ', 'starts_at' => '2026-07-01 21:00:00'],
            ['code' => 'J82', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1G', 'away' => '3AEHIJ', 'starts_at' => '2026-07-01 17:00:00'],
            ['code' => 'J83', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '2K', 'away' => '2L', 'starts_at' => '2026-07-02 20:00:00'],
            ['code' => 'J84', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1H', 'away' => '2J', 'starts_at' => '2026-07-02 16:00:00'],
            ['code' => 'J85', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1B', 'away' => '3EFGIJ', 'starts_at' => '2026-07-03 00:00:00'],
            ['code' => 'J86', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1J', 'away' => '2H', 'starts_at' => '2026-07-03 19:00:00'],
            ['code' => 'J87', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '1K', 'away' => '3DEIJL', 'starts_at' => '2026-07-03 22:30:00'],
            ['code' => 'J88', 'round' => 'round_of_32', 'stage' => 'round_of_32', 'home' => '2D', 'away' => '2G', 'starts_at' => '2026-07-03 15:00:00'],
            ['code' => 'J89', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W74', 'away' => 'W77', 'starts_at' => '2026-07-04 18:00:00'],
            ['code' => 'J90', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W73', 'away' => 'W75', 'starts_at' => '2026-07-04 14:00:00'],
            ['code' => 'J91', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W76', 'away' => 'W78', 'starts_at' => '2026-07-05 17:00:00'],
            ['code' => 'J92', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W79', 'away' => 'W80', 'starts_at' => '2026-07-05 21:00:00'],
            ['code' => 'J93', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W83', 'away' => 'W84', 'starts_at' => '2026-07-06 16:00:00'],
            ['code' => 'J94', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W81', 'away' => 'W82', 'starts_at' => '2026-07-06 21:00:00'],
            ['code' => 'J95', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W86', 'away' => 'W88', 'starts_at' => '2026-07-07 13:00:00'],
            ['code' => 'J96', 'round' => 'round_of_16', 'stage' => 'round_of_16', 'home' => 'W85', 'away' => 'W87', 'starts_at' => '2026-07-07 17:00:00'],
            ['code' => 'J97', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W89', 'away' => 'W90', 'starts_at' => '2026-07-09 17:00:00'],
            ['code' => 'J98', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W93', 'away' => 'W94', 'starts_at' => '2026-07-10 16:00:00'],
            ['code' => 'J99', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W91', 'away' => 'W92', 'starts_at' => '2026-07-11 18:00:00'],
            ['code' => 'J100', 'round' => 'quarter_final', 'stage' => 'quarter_final', 'home' => 'W95', 'away' => 'W96', 'starts_at' => '2026-07-11 22:00:00'],
            ['code' => 'J101', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W97', 'away' => 'W98', 'starts_at' => '2026-07-14 16:00:00'],
            ['code' => 'J102', 'round' => 'semi_final', 'stage' => 'semi_final', 'home' => 'W99', 'away' => 'W100', 'starts_at' => '2026-07-15 16:00:00'],
            ['code' => 'J103', 'round' => 'third_place', 'stage' => 'third_place', 'home' => 'L101', 'away' => 'L102', 'starts_at' => '2026-07-18 18:00:00'],
            ['code' => 'J104', 'round' => 'final', 'stage' => 'final', 'home' => 'W101', 'away' => 'W102', 'starts_at' => '2026-07-19 16:00:00'],
        ];
    }
}
