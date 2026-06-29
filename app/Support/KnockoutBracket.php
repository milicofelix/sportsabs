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
            ->with(['homeTeam', 'awayTeam'])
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
        if ((int) $competition->season === 2022 || str_contains($competition->slug, '2022')) {
            return $this->worldCup2022Definitions();
        }

        return $this->worldCup2026Definitions();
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
