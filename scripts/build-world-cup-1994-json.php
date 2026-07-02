<?php

declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Uso: php scripts/build-world-cup-1994-json.php <html-dir> <output-json>\n");
    exit(1);
}

$sourceDirectory = rtrim($argv[1], DIRECTORY_SEPARATOR);
$outputPath = $argv[2];

$teams = [
    'Argentina' => ['name' => 'Argentina', 'slug' => 'argentina', 'short_name' => 'ARG', 'country_code' => 'ARG', 'flag' => '🇦🇷'],
    'Belgium' => ['name' => 'Bélgica', 'slug' => 'belgica', 'short_name' => 'BEL', 'country_code' => 'BEL', 'flag' => '🇧🇪'],
    'Bolivia' => ['name' => 'Bolívia', 'slug' => 'bolivia', 'short_name' => 'BOL', 'country_code' => 'BOL', 'flag' => '🇧🇴'],
    'Brazil' => ['name' => 'Brasil', 'slug' => 'brasil', 'short_name' => 'BRA', 'country_code' => 'BRA', 'flag' => '🇧🇷'],
    'Bulgaria' => ['name' => 'Bulgária', 'slug' => 'bulgaria', 'short_name' => 'BUL', 'country_code' => 'BUL', 'flag' => '🇧🇬'],
    'Cameroon' => ['name' => 'Camarões', 'slug' => 'camaroes', 'short_name' => 'CMR', 'country_code' => 'CMR', 'flag' => '🇨🇲'],
    'Colombia' => ['name' => 'Colômbia', 'slug' => 'colombia', 'short_name' => 'COL', 'country_code' => 'COL', 'flag' => '🇨🇴'],
    'Germany' => ['name' => 'Alemanha', 'slug' => 'alemanha', 'short_name' => 'GER', 'country_code' => 'GER', 'flag' => '🇩🇪'],
    'Greece' => ['name' => 'Grécia', 'slug' => 'grecia', 'short_name' => 'GRE', 'country_code' => 'GRE', 'flag' => '🇬🇷'],
    'Italy' => ['name' => 'Itália', 'slug' => 'italia', 'short_name' => 'ITA', 'country_code' => 'ITA', 'flag' => '🇮🇹'],
    'Mexico' => ['name' => 'México', 'slug' => 'mexico', 'short_name' => 'MEX', 'country_code' => 'MEX', 'flag' => '🇲🇽'],
    'Morocco' => ['name' => 'Marrocos', 'slug' => 'marrocos', 'short_name' => 'MAR', 'country_code' => 'MAR', 'flag' => '🇲🇦'],
    'Netherlands' => ['name' => 'Holanda', 'slug' => 'holanda', 'short_name' => 'NED', 'country_code' => 'NED', 'flag' => '🇳🇱'],
    'Nigeria' => ['name' => 'Nigéria', 'slug' => 'nigeria', 'short_name' => 'NGA', 'country_code' => 'NGA', 'flag' => '🇳🇬'],
    'Norway' => ['name' => 'Noruega', 'slug' => 'noruega', 'short_name' => 'NOR', 'country_code' => 'NOR', 'flag' => '🇳🇴'],
    'Republic of Ireland' => ['name' => 'Irlanda', 'slug' => 'irlanda', 'short_name' => 'IRL', 'country_code' => 'IRL', 'flag' => '🇮🇪'],
    'Romania' => ['name' => 'Romênia', 'slug' => 'romenia', 'short_name' => 'ROU', 'country_code' => 'ROU', 'flag' => '🇷🇴'],
    'Russia' => ['name' => 'Rússia', 'slug' => 'russia', 'short_name' => 'RUS', 'country_code' => 'RUS', 'flag' => '🇷🇺'],
    'Saudi Arabia' => ['name' => 'Arábia Saudita', 'slug' => 'arabia-saudita', 'short_name' => 'KSA', 'country_code' => 'KSA', 'flag' => '🇸🇦'],
    'South Korea' => ['name' => 'República da Coreia', 'slug' => 'republica-da-coreia', 'short_name' => 'KOR', 'country_code' => 'KOR', 'flag' => '🇰🇷'],
    'Spain' => ['name' => 'Espanha', 'slug' => 'espanha', 'short_name' => 'ESP', 'country_code' => 'ESP', 'flag' => '🇪🇸'],
    'Sweden' => ['name' => 'Suécia', 'slug' => 'suecia', 'short_name' => 'SWE', 'country_code' => 'SWE', 'flag' => '🇸🇪'],
    'Switzerland' => ['name' => 'Suíça', 'slug' => 'suica', 'short_name' => 'SUI', 'country_code' => 'SUI', 'flag' => '🇨🇭'],
    'United States' => ['name' => 'EUA', 'slug' => 'eua', 'short_name' => 'USA', 'country_code' => 'USA', 'flag' => '🇺🇸'],
];

$matches = [];
$seenTeams = [];

foreach (range('a', 'f') as $letter) {
    $group = 'Grupo '.strtoupper($letter);

    foreach (extractFootballBoxes("{$sourceDirectory}/group-{$letter}.html") as $box) {
        $match = matchPayload($box, $teams, 'group', $group);
        $matches[] = $match;
        $seenTeams[$match['home_team']] = $group;
        $seenTeams[$match['away_team']] = $group;
    }
}

$knockoutStages = [
    ...array_fill(0, 8, 'round_of_16'),
    ...array_fill(0, 4, 'quarter_final'),
    ...array_fill(0, 2, 'semi_final'),
    'third_place',
    'final',
];

foreach (extractFootballBoxes("{$sourceDirectory}/knockout.html") as $index => $box) {
    $matches[] = matchPayload($box, $teams, $knockoutStages[$index] ?? 'knockout', null);
}

if (count($matches) !== 52) {
    throw new RuntimeException('Quantidade inesperada de jogos extraidos: '.count($matches));
}

file_put_contents($outputPath, json_encode([
    'competition' => [
        'name' => 'Copa do Mundo 1994',
        'slug' => 'copa-do-mundo-1994',
        'sport' => 'football',
        'season' => '1994',
        'country' => 'Estados Unidos',
        'starts_on' => '1994-06-17',
        'ends_on' => '1994-07-17',
        'format' => [
            'qualified_third_place_count' => 4,
        ],
        'source' => 'Wikipedia/FIFA match reports snapshot generated for Arena ABS',
    ],
    'teams' => collectTeams($teams, $seenTeams),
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
            'home' => teamName($xpath, 'fhome', $box),
            'away' => teamName($xpath, 'faway', $box),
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

    $startsAt = startsAtSaoPaulo($box['date'], $box['time'], $box['venue']);
    $homeSlug = $teams[$box['home']]['slug'];
    $awaySlug = $teams[$box['away']]['slug'];
    $score = parseScore($box['score']);

    return array_filter([
        'home_team' => $homeSlug,
        'away_team' => $awaySlug,
        'slug' => "{$homeSlug}-{$awaySlug}-".$startsAt->format('Y-m-d'),
        'stage' => $stage,
        'group' => $group,
        'starts_at' => $startsAt->format('Y-m-d H:i:s'),
        'venue' => $box['venue'] ?: null,
        'status' => 'finished',
        'score' => ['home' => $score[0], 'away' => $score[1]],
        'score_note' => scoreNote($box['score']),
        'penalty_score' => penaltyScore($box['full_text']),
        'source' => 'Wikipedia 2006 FIFA World Cup match page with FIFA match report references',
        'events' => [
            ...eventsForTeam($box['home_events'], $homeSlug),
            ...eventsForTeam($box['away_events'], $awaySlug),
        ],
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

        if ($player === '' || preg_match_all('/(\d+)(?:\+\d+)?\'/u', $text, $matches) === 0) {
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
    return array_map(fn (array $event): array => [...$event, 'team' => $teamSlug], $events);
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
    return str_contains(normalize($score), 'a.e.t.') ? 'apos prorrogacao' : null;
}

function penaltyScore(string $text): ?array
{
    if (preg_match('/Penalties.*?(\d+)\s*[–-]\s*(\d+)/u', $text, $matches) !== 1) {
        return null;
    }

    return ['home' => (int) $matches[1], 'away' => (int) $matches[2]];
}

function collectTeams(array $teams, array $groups): array
{
    $payload = [];

    foreach ($teams as $team) {
        if (isset($groups[$team['slug']])) {
            $payload[] = [...$team, 'group' => $groups[$team['slug']]];
        }
    }

    usort($payload, fn (array $left, array $right): int => $left['name'] <=> $right['name']);

    return $payload;
}

function startsAtSaoPaulo(string $date, string $time, string $venue): DateTimeImmutable
{
    if (! preg_match('/^(\d{4}-\d{2}-\d{2})$/', $date)) {
        throw new RuntimeException("Data invalida: {$date}");
    }

    if (! preg_match('/(\d{1,2}):(\d{2})/', $time, $parts)) {
        throw new RuntimeException("Horario invalido: {$time}");
    }

    return (new DateTimeImmutable(sprintf('%s %02d:%02d:00', $date, (int) $parts[1], (int) $parts[2]), new DateTimeZone(venueTimezone($venue))))
        ->setTimezone(new DateTimeZone('America/Sao_Paulo'));
}

function venueTimezone(string $venue): string
{
    foreach ([
        'Rose Bowl' => 'America/Los_Angeles',
        'Stanford Stadium' => 'America/Los_Angeles',
        'Pontiac Silverdome' => 'America/Detroit',
        'Soldier Field' => 'America/Chicago',
        'Cotton Bowl' => 'America/Chicago',
        'Citrus Bowl' => 'America/New_York',
        'Giants Stadium' => 'America/New_York',
        'Foxboro Stadium' => 'America/New_York',
        'Robert F. Kennedy Memorial Stadium' => 'America/New_York',
        'RFK Stadium' => 'America/New_York',
    ] as $needle => $timezone) {
        if (str_contains($venue, $needle)) {
            return $timezone;
        }
    }

    return 'America/New_York';
}

function text(DOMXPath $xpath, string $query, DOMNode $context): string
{
    $node = $xpath->query($query, $context)->item(0);

    return $node ? normalize($node->textContent) : '';
}

function teamName(DOMXPath $xpath, string $class, DOMNode $context): string
{
    $linkText = text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]//span[@itemprop="name"]/a', $context);

    return $linkText !== ''
        ? $linkText
        : text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]//span[@itemprop="name"]', $context);
}

function normalize(string $value): string
{
    $value = str_replace("\xc2\xa0", ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
}
