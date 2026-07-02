<?php

declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Uso: php scripts/build-world-cup-1990-json.php <html-dir> <output-json>\n");
    exit(1);
}

$sourceDirectory = rtrim($argv[1], DIRECTORY_SEPARATOR);
$outputPath = $argv[2];

$teams = [
    'Argentina' => ['name' => 'Argentina', 'slug' => 'argentina', 'short_name' => 'ARG', 'country_code' => 'ARG', 'flag' => '🇦🇷'],
    'Austria' => ['name' => 'Áustria', 'slug' => 'austria', 'short_name' => 'AUT', 'country_code' => 'AUT', 'flag' => '🇦🇹'],
    'Belgium' => ['name' => 'Bélgica', 'slug' => 'belgica', 'short_name' => 'BEL', 'country_code' => 'BEL', 'flag' => '🇧🇪'],
    'Brazil' => ['name' => 'Brasil', 'slug' => 'brasil', 'short_name' => 'BRA', 'country_code' => 'BRA', 'flag' => '🇧🇷'],
    'Cameroon' => ['name' => 'Camarões', 'slug' => 'camaroes', 'short_name' => 'CMR', 'country_code' => 'CMR', 'flag' => '🇨🇲'],
    'Colombia' => ['name' => 'Colômbia', 'slug' => 'colombia', 'short_name' => 'COL', 'country_code' => 'COL', 'flag' => '🇨🇴'],
    'Costa Rica' => ['name' => 'Costa Rica', 'slug' => 'costa-rica', 'short_name' => 'CRC', 'country_code' => 'CRC', 'flag' => '🇨🇷'],
    'Czechoslovakia' => ['name' => 'Tchecoslováquia', 'slug' => 'tchecoslovaquia', 'short_name' => 'TCH', 'country_code' => 'TCH', 'flag' => '🇨🇿'],
    'Egypt' => ['name' => 'Egito', 'slug' => 'egito', 'short_name' => 'EGY', 'country_code' => 'EGY', 'flag' => '🇪🇬'],
    'England' => ['name' => 'Inglaterra', 'slug' => 'inglaterra', 'short_name' => 'ENG', 'country_code' => 'ENG', 'flag' => '🏴'],
    'Italy' => ['name' => 'Itália', 'slug' => 'italia', 'short_name' => 'ITA', 'country_code' => 'ITA', 'flag' => '🇮🇹'],
    'Netherlands' => ['name' => 'Holanda', 'slug' => 'holanda', 'short_name' => 'NED', 'country_code' => 'NED', 'flag' => '🇳🇱'],
    'Republic of Ireland' => ['name' => 'Irlanda', 'slug' => 'irlanda', 'short_name' => 'IRL', 'country_code' => 'IRL', 'flag' => '🇮🇪'],
    'Romania' => ['name' => 'Romênia', 'slug' => 'romenia', 'short_name' => 'ROU', 'country_code' => 'ROU', 'flag' => '🇷🇴'],
    'Scotland' => ['name' => 'Escócia', 'slug' => 'escocia', 'short_name' => 'SCO', 'country_code' => 'SCO', 'flag' => '🏴'],
    'South Korea' => ['name' => 'República da Coreia', 'slug' => 'republica-da-coreia', 'short_name' => 'KOR', 'country_code' => 'KOR', 'flag' => '🇰🇷'],
    'Soviet Union' => ['name' => 'União Soviética', 'slug' => 'uniao-sovietica', 'short_name' => 'URS', 'country_code' => 'URS', 'flag' => '🇷🇺'],
    'Spain' => ['name' => 'Espanha', 'slug' => 'espanha', 'short_name' => 'ESP', 'country_code' => 'ESP', 'flag' => '🇪🇸'],
    'Sweden' => ['name' => 'Suécia', 'slug' => 'suecia', 'short_name' => 'SWE', 'country_code' => 'SWE', 'flag' => '🇸🇪'],
    'United Arab Emirates' => ['name' => 'Emirados Árabes Unidos', 'slug' => 'emirados-arabes-unidos', 'short_name' => 'UAE', 'country_code' => 'UAE', 'flag' => '🇦🇪'],
    'United States' => ['name' => 'EUA', 'slug' => 'eua', 'short_name' => 'USA', 'country_code' => 'USA', 'flag' => '🇺🇸'],
    'Uruguay' => ['name' => 'Uruguai', 'slug' => 'uruguai', 'short_name' => 'URU', 'country_code' => 'URU', 'flag' => '🇺🇾'],
    'Germany' => ['name' => 'Alemanha Ocidental', 'slug' => 'alemanha-ocidental', 'short_name' => 'FRG', 'country_code' => 'FRG', 'flag' => '🇩🇪'],
    'West Germany' => ['name' => 'Alemanha Ocidental', 'slug' => 'alemanha-ocidental', 'short_name' => 'FRG', 'country_code' => 'FRG', 'flag' => '🇩🇪'],
    'Yugoslavia' => ['name' => 'Iugoslávia', 'slug' => 'iugoslavia', 'short_name' => 'YUG', 'country_code' => 'YUG', 'flag' => '🇷🇸'],
];

$officialStandings = [
    'italia' => ['position' => 1, 'played' => 3, 'wins' => 3, 'draws' => 0, 'losses' => 0, 'goals_for' => 4, 'goals_against' => 0, 'goal_difference' => 4, 'points' => 6],
    'tchecoslovaquia' => ['position' => 2, 'played' => 3, 'wins' => 2, 'draws' => 0, 'losses' => 1, 'goals_for' => 6, 'goals_against' => 3, 'goal_difference' => 3, 'points' => 4],
    'austria' => ['position' => 3, 'played' => 3, 'wins' => 1, 'draws' => 0, 'losses' => 2, 'goals_for' => 2, 'goals_against' => 3, 'goal_difference' => -1, 'points' => 2],
    'eua' => ['position' => 4, 'played' => 3, 'wins' => 0, 'draws' => 0, 'losses' => 3, 'goals_for' => 2, 'goals_against' => 8, 'goal_difference' => -6, 'points' => 0],
    'camaroes' => ['position' => 1, 'played' => 3, 'wins' => 2, 'draws' => 0, 'losses' => 1, 'goals_for' => 3, 'goals_against' => 5, 'goal_difference' => -2, 'points' => 4],
    'romenia' => ['position' => 2, 'played' => 3, 'wins' => 1, 'draws' => 1, 'losses' => 1, 'goals_for' => 4, 'goals_against' => 3, 'goal_difference' => 1, 'points' => 3],
    'argentina' => ['position' => 3, 'played' => 3, 'wins' => 1, 'draws' => 1, 'losses' => 1, 'goals_for' => 3, 'goals_against' => 2, 'goal_difference' => 1, 'points' => 3],
    'uniao-sovietica' => ['position' => 4, 'played' => 3, 'wins' => 1, 'draws' => 0, 'losses' => 2, 'goals_for' => 4, 'goals_against' => 4, 'goal_difference' => 0, 'points' => 2],
    'brasil' => ['position' => 1, 'played' => 3, 'wins' => 3, 'draws' => 0, 'losses' => 0, 'goals_for' => 4, 'goals_against' => 1, 'goal_difference' => 3, 'points' => 6],
    'costa-rica' => ['position' => 2, 'played' => 3, 'wins' => 2, 'draws' => 0, 'losses' => 1, 'goals_for' => 3, 'goals_against' => 2, 'goal_difference' => 1, 'points' => 4],
    'escocia' => ['position' => 3, 'played' => 3, 'wins' => 1, 'draws' => 0, 'losses' => 2, 'goals_for' => 2, 'goals_against' => 3, 'goal_difference' => -1, 'points' => 2],
    'suecia' => ['position' => 4, 'played' => 3, 'wins' => 0, 'draws' => 0, 'losses' => 3, 'goals_for' => 3, 'goals_against' => 6, 'goal_difference' => -3, 'points' => 0],
    'alemanha-ocidental' => ['position' => 1, 'played' => 3, 'wins' => 2, 'draws' => 1, 'losses' => 0, 'goals_for' => 10, 'goals_against' => 3, 'goal_difference' => 7, 'points' => 5],
    'iugoslavia' => ['position' => 2, 'played' => 3, 'wins' => 2, 'draws' => 0, 'losses' => 1, 'goals_for' => 6, 'goals_against' => 5, 'goal_difference' => 1, 'points' => 4],
    'colombia' => ['position' => 3, 'played' => 3, 'wins' => 1, 'draws' => 1, 'losses' => 1, 'goals_for' => 3, 'goals_against' => 2, 'goal_difference' => 1, 'points' => 3],
    'emirados-arabes-unidos' => ['position' => 4, 'played' => 3, 'wins' => 0, 'draws' => 0, 'losses' => 3, 'goals_for' => 2, 'goals_against' => 11, 'goal_difference' => -9, 'points' => 0],
    'espanha' => ['position' => 1, 'played' => 3, 'wins' => 2, 'draws' => 1, 'losses' => 0, 'goals_for' => 5, 'goals_against' => 2, 'goal_difference' => 3, 'points' => 5],
    'belgica' => ['position' => 2, 'played' => 3, 'wins' => 2, 'draws' => 0, 'losses' => 1, 'goals_for' => 6, 'goals_against' => 3, 'goal_difference' => 3, 'points' => 4],
    'uruguai' => ['position' => 3, 'played' => 3, 'wins' => 1, 'draws' => 1, 'losses' => 1, 'goals_for' => 2, 'goals_against' => 3, 'goal_difference' => -1, 'points' => 3],
    'republica-da-coreia' => ['position' => 4, 'played' => 3, 'wins' => 0, 'draws' => 0, 'losses' => 3, 'goals_for' => 1, 'goals_against' => 6, 'goal_difference' => -5, 'points' => 0],
    'inglaterra' => ['position' => 1, 'played' => 3, 'wins' => 1, 'draws' => 2, 'losses' => 0, 'goals_for' => 2, 'goals_against' => 1, 'goal_difference' => 1, 'points' => 4],
    'irlanda' => ['position' => 2, 'played' => 3, 'wins' => 0, 'draws' => 3, 'losses' => 0, 'goals_for' => 2, 'goals_against' => 2, 'goal_difference' => 0, 'points' => 3],
    'holanda' => ['position' => 3, 'played' => 3, 'wins' => 0, 'draws' => 3, 'losses' => 0, 'goals_for' => 2, 'goals_against' => 2, 'goal_difference' => 0, 'points' => 3],
    'egito' => ['position' => 4, 'played' => 3, 'wins' => 0, 'draws' => 2, 'losses' => 1, 'goals_for' => 1, 'goals_against' => 2, 'goal_difference' => -1, 'points' => 2],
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
        'name' => 'Copa do Mundo 1990',
        'slug' => 'copa-do-mundo-1990',
        'sport' => 'football',
        'season' => '1990',
        'country' => 'Itália',
        'starts_on' => '1990-06-08',
        'ends_on' => '1990-07-08',
        'format' => [
            'qualified_third_place_count' => 4,
            'points_for_win' => 2,
        ],
        'source' => 'Wikipedia/FIFA match reports snapshot generated for Arena ABS',
    ],
    'teams' => collectTeams($teams, $seenTeams, $officialStandings),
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

    $startsAt = startsAtSaoPaulo($box['date'], $box['time']);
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
        'source' => 'Wikipedia 1990 FIFA World Cup match page with FIFA match report references',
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

function collectTeams(array $teams, array $groups, array $standings): array
{
    $payload = [];
    $seen = [];

    foreach ($teams as $team) {
        if (isset($groups[$team['slug']], $seen[$team['slug']]) === false && isset($groups[$team['slug']])) {
            $payload[] = [...$team, 'group' => $groups[$team['slug']], 'standing' => $standings[$team['slug']] ?? null];
            $seen[$team['slug']] = true;
        }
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

    return (new DateTimeImmutable(sprintf('%s %02d:%02d:00', $date, (int) $parts[1], (int) $parts[2]), new DateTimeZone('Europe/Rome')))
        ->setTimezone(new DateTimeZone('America/Sao_Paulo'));
}

function text(DOMXPath $xpath, string $query, DOMNode $context): string
{
    $node = $xpath->query($query, $context)->item(0);

    return $node ? normalize($node->textContent) : '';
}

function teamName(DOMXPath $xpath, string $class, DOMNode $context): string
{
    $node = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]//a[1]', $context)->item(0);

    $name = normalize($node?->attributes?->getNamedItem('title')?->textContent ?? $node?->textContent ?? '');

    return normalize(str_replace([
        ' national football team',
        " men's national soccer team",
        " men's",
    ], '', $name));
}

function normalize(string $value): string
{
    $value = str_replace("\xc2\xa0", ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
}
