<?php

declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Uso: php scripts/build-world-cup-2022-json.php <html-dir> <output-json>\n");
    exit(1);
}

$sourceDirectory = rtrim($argv[1], DIRECTORY_SEPARATOR);
$outputPath = $argv[2];

$teams = [
    'Argentina' => ['name' => 'Argentina', 'slug' => 'argentina', 'short_name' => 'ARG', 'country_code' => 'ARG', 'flag' => '🇦🇷'],
    'Australia' => ['name' => 'Austrália', 'slug' => 'australia', 'short_name' => 'AUS', 'country_code' => 'AUS', 'flag' => '🇦🇺'],
    'Belgium' => ['name' => 'Bélgica', 'slug' => 'belgica', 'short_name' => 'BEL', 'country_code' => 'BEL', 'flag' => '🇧🇪'],
    'Brazil' => ['name' => 'Brasil', 'slug' => 'brasil', 'short_name' => 'BRA', 'country_code' => 'BRA', 'flag' => '🇧🇷'],
    'Cameroon' => ['name' => 'Camarões', 'slug' => 'camaroes', 'short_name' => 'CMR', 'country_code' => 'CMR', 'flag' => '🇨🇲'],
    'Canada' => ['name' => 'Canadá', 'slug' => 'canada', 'short_name' => 'CAN', 'country_code' => 'CAN', 'flag' => '🇨🇦'],
    'Costa Rica' => ['name' => 'Costa Rica', 'slug' => 'costa-rica', 'short_name' => 'CRC', 'country_code' => 'CRC', 'flag' => '🇨🇷'],
    'Croatia' => ['name' => 'Croácia', 'slug' => 'croacia', 'short_name' => 'CRO', 'country_code' => 'CRO', 'flag' => '🇭🇷'],
    'Denmark' => ['name' => 'Dinamarca', 'slug' => 'dinamarca', 'short_name' => 'DEN', 'country_code' => 'DEN', 'flag' => '🇩🇰'],
    'Ecuador' => ['name' => 'Equador', 'slug' => 'equador', 'short_name' => 'ECU', 'country_code' => 'ECU', 'flag' => '🇪🇨'],
    'England' => ['name' => 'Inglaterra', 'slug' => 'inglaterra', 'short_name' => 'ENG', 'country_code' => 'ENG', 'flag' => '🏴󠁧󠁢󠁥󠁮󠁧󠁿'],
    'France' => ['name' => 'França', 'slug' => 'franca', 'short_name' => 'FRA', 'country_code' => 'FRA', 'flag' => '🇫🇷'],
    'Germany' => ['name' => 'Alemanha', 'slug' => 'alemanha', 'short_name' => 'GER', 'country_code' => 'GER', 'flag' => '🇩🇪'],
    'Ghana' => ['name' => 'Gana', 'slug' => 'gana', 'short_name' => 'GHA', 'country_code' => 'GHA', 'flag' => '🇬🇭'],
    'Iran' => ['name' => 'RI do Irã', 'slug' => 'ri-do-ira', 'short_name' => 'IRN', 'country_code' => 'IRN', 'flag' => '🇮🇷'],
    'Japan' => ['name' => 'Japão', 'slug' => 'japao', 'short_name' => 'JPN', 'country_code' => 'JPN', 'flag' => '🇯🇵'],
    'Mexico' => ['name' => 'México', 'slug' => 'mexico', 'short_name' => 'MEX', 'country_code' => 'MEX', 'flag' => '🇲🇽'],
    'Morocco' => ['name' => 'Marrocos', 'slug' => 'marrocos', 'short_name' => 'MAR', 'country_code' => 'MAR', 'flag' => '🇲🇦'],
    'Netherlands' => ['name' => 'Holanda', 'slug' => 'holanda', 'short_name' => 'NED', 'country_code' => 'NED', 'flag' => '🇳🇱'],
    'Poland' => ['name' => 'Polônia', 'slug' => 'polonia', 'short_name' => 'POL', 'country_code' => 'POL', 'flag' => '🇵🇱'],
    'Portugal' => ['name' => 'Portugal', 'slug' => 'portugal', 'short_name' => 'POR', 'country_code' => 'POR', 'flag' => '🇵🇹'],
    'Qatar' => ['name' => 'Catar', 'slug' => 'catar', 'short_name' => 'QAT', 'country_code' => 'QAT', 'flag' => '🇶🇦'],
    'Saudi Arabia' => ['name' => 'Arábia Saudita', 'slug' => 'arabia-saudita', 'short_name' => 'KSA', 'country_code' => 'KSA', 'flag' => '🇸🇦'],
    'Senegal' => ['name' => 'Senegal', 'slug' => 'senegal', 'short_name' => 'SEN', 'country_code' => 'SEN', 'flag' => '🇸🇳'],
    'Serbia' => ['name' => 'Sérvia', 'slug' => 'servia', 'short_name' => 'SRB', 'country_code' => 'SRB', 'flag' => '🇷🇸'],
    'South Korea' => ['name' => 'República da Coreia', 'slug' => 'republica-da-coreia', 'short_name' => 'KOR', 'country_code' => 'KOR', 'flag' => '🇰🇷'],
    'Spain' => ['name' => 'Espanha', 'slug' => 'espanha', 'short_name' => 'ESP', 'country_code' => 'ESP', 'flag' => '🇪🇸'],
    'Switzerland' => ['name' => 'Suíça', 'slug' => 'suica', 'short_name' => 'SUI', 'country_code' => 'SUI', 'flag' => '🇨🇭'],
    'Tunisia' => ['name' => 'Tunísia', 'slug' => 'tunisia', 'short_name' => 'TUN', 'country_code' => 'TUN', 'flag' => '🇹🇳'],
    'United States' => ['name' => 'EUA', 'slug' => 'eua', 'short_name' => 'USA', 'country_code' => 'USA', 'flag' => '🇺🇸'],
    'Uruguay' => ['name' => 'Uruguai', 'slug' => 'uruguai', 'short_name' => 'URU', 'country_code' => 'URU', 'flag' => '🇺🇾'],
    'Wales' => ['name' => 'País de Gales', 'slug' => 'pais-de-gales', 'short_name' => 'WAL', 'country_code' => 'WAL', 'flag' => '🏴󠁧󠁢󠁷󠁬󠁳󠁿'],
];

$matches = [];
$seenTeams = [];

foreach (range('a', 'h') as $letter) {
    $group = 'Grupo '.strtoupper($letter);
    $path = "{$sourceDirectory}/worldcup2022-group-{$letter}.html";

    foreach (extractFootballBoxes($path) as $box) {
        $match = matchPayload($box, $teams, 'group', $group);
        $matches[] = $match;
        $seenTeams[$match['home_team']] = $group;
        $seenTeams[$match['away_team']] = $group;
    }
}

$knockoutPath = "{$sourceDirectory}/worldcup2022-knockout.html";
$knockoutStages = [
    ...array_fill(0, 8, 'round_of_16'),
    ...array_fill(0, 4, 'quarter_final'),
    ...array_fill(0, 2, 'semi_final'),
    'third_place',
    'final',
];

foreach (extractFootballBoxes($knockoutPath) as $index => $box) {
    $matches[] = matchPayload($box, $teams, $knockoutStages[$index] ?? 'knockout', null);
}

if (count($matches) !== 64) {
    throw new RuntimeException('Quantidade inesperada de jogos extraidos: '.count($matches));
}

$teamsPayload = collectTeams($teams, $seenTeams);

file_put_contents($outputPath, json_encode([
    'competition' => [
        'name' => 'Copa do Mundo 2022',
        'slug' => 'copa-do-mundo-2022',
        'sport' => 'football',
        'season' => '2022',
        'country' => 'Catar',
        'starts_on' => '2022-11-20',
        'ends_on' => '2022-12-18',
        'source' => 'Wikipedia/FIFA match reports snapshot generated for Arena ABS',
    ],
    'teams' => $teamsPayload,
    'matches' => $matches,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);

function extractFootballBoxes(string $path): array
{
    if (! file_exists($path)) {
        throw new RuntimeException("HTML nao encontrado: {$path}");
    }

    $document = new DOMDocument();
    libxml_use_internal_errors(true);
    $document->loadHTML(file_get_contents($path));
    libxml_clear_errors();
    $xpath = new DOMXPath($document);
    $boxes = [];

    foreach ($xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " footballbox ")]') as $box) {
        $boxes[] = [
            'date' => text($xpath, './/span[contains(concat(" ", normalize-space(@class), " "), " dtstart ")]', $box),
            'time' => text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " ftime ")]', $box),
            'home' => text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " fhome ")]//span[@itemprop="name"]/a', $box),
            'away' => text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " faway ")]//span[@itemprop="name"]/a', $box),
            'score' => text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " fscore ")]', $box),
            'venue' => text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " fright ")]//*[@itemprop="name address"]', $box),
            'full_text' => normalize($box->textContent),
            'home_events' => goalEvents($xpath, $box, 'home'),
            'away_events' => goalEvents($xpath, $box, 'away'),
        ];
    }

    return $boxes;
}

function matchPayload(array $box, array $teams, string $stage, ?string $group): array
{
    if (! isset($teams[$box['home']], $teams[$box['away']])) {
        throw new RuntimeException("Selecao sem mapeamento: {$box['home']} x {$box['away']}");
    }

    $startsAt = startsAtSaoPaulo($box['date'], $box['time']);
    $homeSlug = $teams[$box['home']]['slug'];
    $awaySlug = $teams[$box['away']]['slug'];
    $score = parseScore($box['score']);
    $events = [
        ...eventsForTeam($box['home_events'], $homeSlug),
        ...eventsForTeam($box['away_events'], $awaySlug),
    ];

    return array_filter([
        'home_team' => $homeSlug,
        'away_team' => $awaySlug,
        'slug' => "{$homeSlug}-{$awaySlug}-".$startsAt->format('Y-m-d'),
        'stage' => $stage,
        'group' => $group,
        'starts_at' => $startsAt->format('Y-m-d H:i:s'),
        'venue' => $box['venue'] ?: null,
        'status' => 'finished',
        'score' => [
            'home' => $score[0],
            'away' => $score[1],
        ],
        'score_note' => scoreNote($box['score']),
        'penalty_score' => penaltyScore($box['full_text']),
        'source' => 'Wikipedia 2022 FIFA World Cup match page with FIFA match report references',
        'events' => $events,
    ], fn ($value) => $value !== null);
}

function goalEvents(DOMXPath $xpath, DOMNode $box, string $side): array
{
    $class = $side === 'home' ? 'fhgoal' : 'fagoal';
    $events = [];

    foreach ($xpath->query('.//td[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]//li', $box) as $item) {
        $playerNode = $xpath->query('.//a[1]', $item)->item(0);
        $player = normalize($playerNode?->attributes?->getNamedItem('title')?->textContent ?? $playerNode?->textContent ?? '');
        $text = normalize($item->textContent);

        if ($player === '') {
            continue;
        }

        if (preg_match_all('/(\d+)(?:\+\d+)?\'/u', $text, $matches) === 0) {
            continue;
        }

        foreach ($matches[1] as $minute) {
            $events[] = [
                'type' => str_contains($text, 'o.g.') ? 'own_goal' : 'goal',
                'minute' => (int) $minute,
                'player' => $player,
                'penalty' => str_contains($text, 'pen.'),
            ];
        }
    }

    return $events;
}

function eventsForTeam(array $events, string $teamSlug): array
{
    return array_map(fn (array $event): array => [
        ...$event,
        'team' => $teamSlug,
    ], $events);
}

function parseScore(string $score): array
{
    if (preg_match('/(\d+)\s*[–-]\s*(\d+)/u', normalize($score), $matches) !== 1) {
        throw new RuntimeException("Placar invalido: {$score}");
    }

    return [(int) $matches[1], (int) $matches[2]];
}

function scoreNote(string $score): ?string
{
    $score = normalize($score);

    if (str_contains($score, 'a.e.t.')) {
        return 'apos prorrogacao';
    }

    return null;
}

function penaltyScore(string $text): ?array
{
    if (preg_match('/Penalties.*?(\d+)\s*[–-]\s*(\d+)/u', $text, $matches) !== 1) {
        return null;
    }

    return [
        'home' => (int) $matches[1],
        'away' => (int) $matches[2],
    ];
}

function collectTeams(array $teams, array $groups): array
{
    $payload = [];

    foreach ($teams as $team) {
        if (! isset($groups[$team['slug']])) {
            continue;
        }

        $payload[] = [
            ...$team,
            'group' => $groups[$team['slug']],
        ];
    }

    usort($payload, fn (array $left, array $right): int => $left['name'] <=> $right['name']);

    return $payload;
}

function startsAtSaoPaulo(string $date, string $time): DateTimeImmutable
{
    if (! preg_match('/^(\d{4}-\d{2}-\d{2})$/', $date)) {
        throw new RuntimeException("Data invalida: {$date}");
    }

    if (! preg_match('/(\d{1,2}):(\d{2})/', $time, $parts)) {
        throw new RuntimeException("Horario invalido: {$time}");
    }

    return (new DateTimeImmutable(sprintf('%s %02d:%02d:00', $date, (int) $parts[1], (int) $parts[2]), new DateTimeZone('Asia/Qatar')))
        ->setTimezone(new DateTimeZone('America/Sao_Paulo'));
}

function text(DOMXPath $xpath, string $query, DOMNode $context): string
{
    $node = $xpath->query($query, $context)->item(0);

    return $node ? normalize($node->textContent) : '';
}

function normalize(string $value): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
}
