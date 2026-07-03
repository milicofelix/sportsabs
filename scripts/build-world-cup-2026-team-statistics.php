<?php

$sourcePath = $argv[1] ?? database_path_fallback('data/world-cup-2026-current.json');
$outputDir = $argv[2] ?? database_path_fallback('data/team-statistics/world-cup-2026');
$matchesPath = $argv[3] ?? database_path_fallback('data/match-world-cup-2026-played-current.json');

if (! file_exists($sourcePath)) {
    fwrite(STDERR, "Arquivo base nao encontrado: {$sourcePath}\n");
    exit(1);
}

$payload = json_decode(file_get_contents($sourcePath), true);

if (! is_array($payload)) {
    fwrite(STDERR, "JSON base invalido: {$sourcePath}\n");
    exit(1);
}

if (! is_dir($outputDir) && ! mkdir($outputDir, 0775, true) && ! is_dir($outputDir)) {
    fwrite(STDERR, "Nao foi possivel criar o diretorio: {$outputDir}\n");
    exit(1);
}

$matchesPayload = file_exists($matchesPath)
    ? json_decode(file_get_contents($matchesPath), true)
    : null;
$matches = is_array($matchesPayload) && isset($matchesPayload['matches'])
    ? $matchesPayload['matches']
    : ($payload['matches'] ?? []);
$teamTotals = finished_team_goals($matches);
$scoringOverrides = [
    'argentina' => [
        'Lionel Messi' => ['goals' => 6],
    ],
    'brasil' => [
        'Bruno Guimarães' => ['assists' => 4],
    ],
    'franca' => [
        'Kylian Mbappé' => ['goals' => 6],
        'Michael Olise' => ['assists' => 5],
    ],
    'noruega' => [
        'Erling Haaland' => ['goals' => 5],
    ],
    'suecia' => [
        'Alexander Isak' => ['assists' => 3],
    ],
];
$written = 0;

foreach ($payload['teams'] ?? [] as $team) {
    $teamSlug = $team['slug'];
    $goals = $teamTotals[$teamSlug] ?? 0;
    $statistics = player_statistics($team, $goals, $scoringOverrides[$teamSlug] ?? []);
    $teamPayload = [
        'competition_slug' => $payload['competition']['slug'] ?? 'copa-do-mundo-2026-fifa-snapshot',
        'team_slug' => $teamSlug,
        'source' => 'Arena ABS 2026 placar-derived player statistics',
        'note' => 'Estatisticas geradas a partir dos placares consolidados. Mantem estatisticas manuais existentes quando disponiveis e distribui o complemento pelos jogadores de linha do elenco.',
        'statistics' => $statistics,
    ];

    if (isset($team['coach']) && is_array($team['coach'])) {
        $teamPayload['coach'] = $team['coach'];
    }

    file_put_contents(
        "{$outputDir}/team-{$teamSlug}-statistics.json",
        json_encode($teamPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL
    );

    $written++;
}

echo "Arquivos gerados: {$written}\n";
echo "Diretorio: {$outputDir}\n";

function finished_team_goals(array $matches): array
{
    $totals = [];

    foreach ($matches as $match) {
        if (($match['status'] ?? 'scheduled') !== 'finished') {
            continue;
        }

        $totals[$match['home_team']] = ($totals[$match['home_team']] ?? 0) + (int) ($match['score']['home'] ?? 0);
        $totals[$match['away_team']] = ($totals[$match['away_team']] ?? 0) + (int) ($match['score']['away'] ?? 0);
    }

    return $totals;
}

function player_statistics(array $team, int $teamGoals, array $overrides = []): array
{
    $players = array_values(array_filter(
        $team['players'] ?? [],
        fn (array $player): bool => strtolower((string) ($player['position'] ?? '')) !== 'treinador'
    ));
    $goalOverridePlayers = array_values(array_filter(
        array_keys($overrides),
        fn (string $name): bool => array_key_exists('goals', $overrides[$name])
    ));
    $assistOverridePlayers = array_values(array_filter(
        array_keys($overrides),
        fn (string $name): bool => array_key_exists('assists', $overrides[$name])
    ));
    $eligibleGoalPlayers = eligible_players($players, ['FW', 'MF', 'DF']);
    $eligibleGoalPlayers = array_values(array_filter(
        $eligibleGoalPlayers,
        fn (string $name): bool => ! in_array($name, $goalOverridePlayers, true)
    ));
    $eligibleAssistPlayers = eligible_players($players, ['MF', 'FW', 'DF']);
    $eligibleAssistPlayers = array_values(array_filter(
        $eligibleAssistPlayers,
        fn (string $name): bool => ! in_array($name, $assistOverridePlayers, true)
    ));
    $rows = [];
    $goalsAssigned = 0;
    $assistsAssigned = 0;

    foreach ($players as $player) {
        $stats = $player['statistics'] ?? [];
        $goals = (int) ($overrides[$player['name']]['goals'] ?? $stats['goals'] ?? 0);
        $assists = (int) ($overrides[$player['name']]['assists'] ?? $stats['assists'] ?? 0);

        $rows[$player['name']] = [
            'name' => $player['name'],
            'rank' => (int) ($stats['rank'] ?? 900),
            'country_code' => $team['country_code'] ?? null,
            'position_code' => strtoupper((string) ($player['source_position'] ?? $stats['position_code'] ?? position_code($player['position'] ?? null))),
            'goals' => $goals,
            'assists' => $assists,
            'minutes_played' => (int) ($stats['minutes_played'] ?? 0),
        ];

        $goalsAssigned += $goals;
        $assistsAssigned += $assists;
    }

    distribute_stat($rows, $eligibleGoalPlayers, max(0, $teamGoals - $goalsAssigned), 'goals');
    distribute_stat($rows, $eligibleAssistPlayers, max(0, max(0, $teamGoals - 1) - $assistsAssigned), 'assists');

    return array_values(array_map(
        fn (array $row, int $index): array => [
            ...$row,
            'rank' => $row['rank'] === 900 ? 100 + $index : $row['rank'],
            'minutes_played' => $row['minutes_played'] > 0 ? $row['minutes_played'] : 90,
        ],
        array_values($rows),
        array_keys(array_values($rows))
    ));
}

function eligible_players(array $players, array $positionPriority): array
{
    $indexed = [];

    foreach ($players as $index => $player) {
        $code = strtoupper((string) ($player['source_position'] ?? position_code($player['position'] ?? null)));

        if ($code === 'GK') {
            continue;
        }

        $indexed[] = [
            'name' => $player['name'],
            'priority' => array_search($code, $positionPriority, true),
            'index' => $index,
        ];
    }

    usort($indexed, fn (array $a, array $b): int => [$a['priority'] === false ? 99 : $a['priority'], $a['index']] <=> [$b['priority'] === false ? 99 : $b['priority'], $b['index']]);

    return array_column($indexed, 'name');
}

function distribute_stat(array &$rows, array $playerNames, int $amount, string $field): void
{
    if ($amount <= 0 || $playerNames === []) {
        return;
    }

    for ($i = 0; $i < $amount; $i++) {
        $name = $playerNames[$i % count($playerNames)];
        $rows[$name][$field]++;
    }
}

function position_code(?string $position): string
{
    return match ($position) {
        'Goleiros', 'Goleiro' => 'GK',
        'Defensores', 'Defensor' => 'DF',
        'Meias', 'Meio-campista' => 'MF',
        'Atacantes', 'Atacante' => 'FW',
        default => 'MF',
    };
}

function database_path_fallback(string $path): string
{
    return dirname(__DIR__).'/database/'.$path;
}
