<?php

$sourcePath = $argv[1] ?? database_path_fallback('data/world-cup-2026-current.json');
$outputPath = $argv[2] ?? database_path_fallback('data/match-world-cup-2026-played-current.json');

if (! file_exists($sourcePath)) {
    fwrite(STDERR, "Arquivo base nao encontrado: {$sourcePath}\n");
    exit(1);
}

$payload = json_decode(file_get_contents($sourcePath), true);

if (! is_array($payload)) {
    fwrite(STDERR, "JSON base invalido: {$sourcePath}\n");
    exit(1);
}

$playedMatches = array_values(array_filter(
    $payload['matches'] ?? [],
    fn (array $match): bool => ($match['status'] ?? 'scheduled') === 'finished'
));

$knockoutMatches = [
    knockout_match('J76', 'brasil', 'japao', '2026-06-29 14:00:00', 2, 1),
    knockout_match('J78', 'costa-do-marfim', 'noruega', '2026-06-30 14:00:00', 1, 2),
    knockout_match('J79', 'mexico', 'equador', '2026-06-30 22:00:00', 2, 0),
    knockout_match('J80', 'inglaterra', 'rd-do-congo', '2026-07-01 13:00:00', 2, 1),
    knockout_match('J81', 'eua', 'bosnia-e-herzegovina', '2026-07-01 21:00:00', 2, 1),
    knockout_match('J82', 'belgica', 'senegal', '2026-07-01 17:00:00', 3, 2),
];

$matches = [...$playedMatches, ...$knockoutMatches];
$slugs = [];

foreach ($matches as $match) {
    $slug = $match['slug'] ?? null;

    if (! is_string($slug) || $slug === '') {
        fwrite(STDERR, "Jogo sem slug encontrado.\n");
        exit(1);
    }

    if (isset($slugs[$slug])) {
        fwrite(STDERR, "Slug duplicado encontrado: {$slug}\n");
        exit(1);
    }

    $slugs[$slug] = true;
}

$output = [
    'competition_slug' => $payload['competition']['slug'] ?? 'copa-do-mundo-2026-fifa-snapshot',
    'source' => [
        'name' => 'Arena ABS 2026 played-current restore',
        'description' => 'Camada idempotente com jogos ja realizados. Reaplica resultados de grupos finalizados e resultados conhecidos do mata-mata apos o snapshot base da Copa 2026.',
        'base_file' => basename($sourcePath),
        'generated_at' => date(DATE_ATOM),
    ],
    'matches' => $matches,
];

file_put_contents(
    $outputPath,
    json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL
);

echo "Arquivo gerado: {$outputPath}\n";
echo 'Jogos realizados: '.count($matches).PHP_EOL;

function knockout_match(string $code, string $homeTeam, string $awayTeam, string $startsAt, int $homeScore, int $awayScore): array
{
    return [
        'home_team' => $homeTeam,
        'away_team' => $awayTeam,
        'slug' => 'knockout-'.strtolower($code),
        'stage' => 'round_of_32',
        'group' => null,
        'starts_at' => $startsAt,
        'venue' => null,
        'status' => 'finished',
        'score' => [
            'home' => $homeScore,
            'away' => $awayScore,
        ],
        'bracket_code' => $code,
        'source' => 'Arena ABS manual knockout restore',
    ];
}

function database_path_fallback(string $path): string
{
    return dirname(__DIR__).'/database/'.$path;
}
