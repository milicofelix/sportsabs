<?php

declare(strict_types=1);

if ($argc < 6) {
    fwrite(STDERR, "Uso: php scripts/build-world-cup-2026-current-json.php <base-snapshot> <official-matches-json> <remaining-rosters-json> <team-json-dir> <output-json>\n");
    exit(1);
}

[$script, $baseSnapshotPath, $officialMatchesPath, $remainingRostersPath, $teamJsonDirectory, $outputPath] = $argv;

$base = readJson($baseSnapshotPath);
$officialMatches = readJson($officialMatchesPath);
$remainingRosters = readJson($remainingRostersPath);
$teamJsonDirectory = rtrim($teamJsonDirectory, DIRECTORY_SEPARATOR);

$teams = [];

foreach ($base['teams'] ?? [] as $team) {
    $teams[$team['slug']] = $team;
}

foreach (($remainingRosters['teams'] ?? []) as $team) {
    mergeRoster($teams, $team);
}

foreach (glob($teamJsonDirectory.'/team-*-elenco.json') ?: [] as $teamFile) {
    $payload = readJson($teamFile);

    if (($payload['competition_slug'] ?? null) !== ($base['competition']['slug'] ?? null) || ! isset($payload['team'])) {
        continue;
    }

    mergeRoster($teams, $payload['team']);
}

foreach (glob($teamJsonDirectory.'/team-*-statistics.json') ?: [] as $statisticsFile) {
    $payload = readJson($statisticsFile);

    if (($payload['competition_slug'] ?? null) !== ($base['competition']['slug'] ?? null) || ! isset($payload['team_slug'])) {
        continue;
    }

    mergeStatisticsRoster($teams, $payload);
}

$matches = $officialMatches['matches'] ?? [];

$base['competition']['source'] = 'Arena ABS canonical 2026 snapshot';
$base['competition']['source_files'] = [
    basename($baseSnapshotPath),
    basename($officialMatchesPath),
    basename($remainingRostersPath),
    'team-*-elenco.json',
];
$base['competition']['generated_at'] = $officialMatches['source']['generated_at'] ?? null;
$base['competition']['note'] = 'Snapshot canonico para bootstrap de producao. Consolida selecoes, elencos manuais/agregados e jogos oficiais da fase de grupos disponiveis.';
$base['teams'] = array_values($teams);
$base['matches'] = $matches;

validateCanonicalPayload($base);

file_put_contents($outputPath, json_encode($base, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);

function readJson(string $path): array
{
    if (! file_exists($path)) {
        throw new RuntimeException("Arquivo nao encontrado: {$path}");
    }

    $payload = json_decode(file_get_contents($path), true);

    if (! is_array($payload)) {
        throw new RuntimeException("JSON invalido: {$path}");
    }

    return $payload;
}

function mergeRoster(array &$teams, array $rosterTeam): void
{
    $slug = $rosterTeam['slug'] ?? null;

    if (! is_string($slug) || $slug === '' || ! isset($teams[$slug])) {
        return;
    }

    $teams[$slug] = [
        ...$teams[$slug],
        ...array_filter($rosterTeam, fn (mixed $value): bool => $value !== null),
        'group' => $teams[$slug]['group'] ?? $rosterTeam['group'] ?? null,
        'standing' => $teams[$slug]['standing'] ?? null,
        'coach' => $rosterTeam['coach'] ?? $teams[$slug]['coach'] ?? null,
        'players' => $rosterTeam['players'] ?? $teams[$slug]['players'] ?? [],
    ];
}

function mergeStatisticsRoster(array &$teams, array $payload): void
{
    $slug = $payload['team_slug'];

    if (! isset($teams[$slug])) {
        return;
    }

    if (count($teams[$slug]['players'] ?? []) > 0) {
        return;
    }

    $teams[$slug]['coach'] = $payload['coach'] ?? $teams[$slug]['coach'] ?? null;
    $teams[$slug]['players'] = array_map(fn (array $player): array => [
        'name' => $player['name'],
        'position' => positionLabel((string) ($player['position_code'] ?? '')),
        'source_position' => $player['position_code'] ?? null,
        'statistics' => [
            'rank' => (int) $player['rank'],
            'goals' => (int) ($player['goals'] ?? 0),
            'assists' => (int) ($player['assists'] ?? 0),
            'minutes_played' => (int) ($player['minutes_played'] ?? 0),
            'position_code' => strtoupper((string) ($player['position_code'] ?? '')),
        ],
    ], $payload['statistics'] ?? []);
}

function positionLabel(string $code): ?string
{
    return match (strtoupper($code)) {
        'GK' => 'Goleiro',
        'DF' => 'Defensor',
        'MF' => 'Meio-campista',
        'FW' => 'Atacante',
        default => null,
    };
}

function validateCanonicalPayload(array $payload): void
{
    $teams = $payload['teams'] ?? [];
    $matches = $payload['matches'] ?? [];

    if (count($teams) !== 48) {
        throw new RuntimeException('Snapshot canonico 2026 precisa conter 48 selecoes. Encontrado: '.count($teams));
    }

    if (count($matches) !== 72) {
        throw new RuntimeException('Snapshot canonico 2026 precisa conter 72 jogos de fase de grupos. Encontrado: '.count($matches));
    }

    $teamsWithoutPlayers = array_values(array_filter($teams, fn (array $team): bool => count($team['players'] ?? []) === 0));
    $teamsWithoutCoach = array_values(array_filter($teams, fn (array $team): bool => ! isset($team['coach']['name'])));

    if ($teamsWithoutPlayers !== []) {
        throw new RuntimeException('Selecoes sem elenco: '.implode(', ', array_column($teamsWithoutPlayers, 'slug')));
    }

    if ($teamsWithoutCoach !== []) {
        throw new RuntimeException('Selecoes sem treinador: '.implode(', ', array_column($teamsWithoutCoach, 'slug')));
    }

    $teamSlugs = array_flip(array_column($teams, 'slug'));

    foreach ($matches as $index => $match) {
        foreach (['home_team', 'away_team'] as $field) {
            if (! isset($teamSlugs[$match[$field] ?? ''])) {
                throw new RuntimeException("Jogo {$index} referencia time inexistente em {$field}: ".($match[$field] ?? 'vazio'));
            }
        }
    }
}
