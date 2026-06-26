<?php

declare(strict_types=1);

if ($argc < 3) {
    fwrite(STDERR, "Uso: php scripts/build-world-cup-2026-group-stage-json.php <html-dir> <output-json>\n");
    exit(1);
}

$sourceDirectory = rtrim($argv[1], DIRECTORY_SEPARATOR);
$outputPath = $argv[2];

$teamSlugs = [
    'Algeria' => 'argelia',
    'Argentina' => 'argentina',
    'Australia' => 'australia',
    'Austria' => 'austria',
    'Belgium' => 'belgica',
    'Bosnia and Herzegovina' => 'bosnia-e-herzegovina',
    'Brazil' => 'brasil',
    'Canada' => 'canada',
    'Cape Verde' => 'cabo-verde',
    'Colombia' => 'colombia',
    'Croatia' => 'croacia',
    'Curaçao' => 'curacau',
    'Czech Republic' => 'tchequia',
    'DR Congo' => 'rd-do-congo',
    'Ecuador' => 'equador',
    'Egypt' => 'egito',
    'England' => 'inglaterra',
    'France' => 'franca',
    'Germany' => 'alemanha',
    'Ghana' => 'gana',
    'Haiti' => 'haiti',
    'Iran' => 'ri-do-ira',
    'Iraq' => 'iraque',
    'Ivory Coast' => 'costa-do-marfim',
    'Japan' => 'japao',
    'Jordan' => 'jordania',
    'Mexico' => 'mexico',
    'Morocco' => 'marrocos',
    'Netherlands' => 'holanda',
    'New Zealand' => 'nova-zelandia',
    'Norway' => 'noruega',
    'Panama' => 'panama',
    'Paraguay' => 'paraguai',
    'Portugal' => 'portugal',
    'Qatar' => 'catar',
    'Saudi Arabia' => 'arabia-saudita',
    'Scotland' => 'escocia',
    'Senegal' => 'senegal',
    'South Africa' => 'africa-do-sul',
    'South Korea' => 'republica-da-coreia',
    'Spain' => 'espanha',
    'Sweden' => 'suecia',
    'Switzerland' => 'suica',
    'Tunisia' => 'tunisia',
    'Turkey' => 'turquia',
    'United States' => 'eua',
    'Uruguay' => 'uruguai',
    'Uzbekistan' => 'uzbequistao',
];

$matches = [];
$targetTimezone = new DateTimeZone('America/Sao_Paulo');

foreach (range('a', 'l') as $letter) {
    $group = 'Grupo '.strtoupper($letter);
    $path = "{$sourceDirectory}/worldcup2026-group-{$letter}.html";

    if (! file_exists($path)) {
        throw new RuntimeException("HTML nao encontrado: {$path}");
    }

    $document = new DOMDocument();
    libxml_use_internal_errors(true);
    $document->loadHTML(file_get_contents($path));
    libxml_clear_errors();

    $xpath = new DOMXPath($document);
    $boxes = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " footballbox ")]');

    foreach ($boxes as $box) {
        $date = text($xpath, './/span[contains(concat(" ", normalize-space(@class), " "), " dtstart ")]', $box);
        $time = text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " ftime ")]', $box);
        $home = text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " fhome ")]//span[@itemprop="name"]/a', $box);
        $away = text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " faway ")]//span[@itemprop="name"]/a', $box);
        $score = text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " fscore ")]', $box);
        $venue = text($xpath, './/*[contains(concat(" ", normalize-space(@class), " "), " fright ")]//*[@itemprop="name address"]', $box);

        if (! isset($teamSlugs[$home], $teamSlugs[$away])) {
            throw new RuntimeException("Selecao sem mapeamento no {$group}: {$home} x {$away}");
        }

        $startsAt = startsAtSaoPaulo($date, $time, $venue, $targetTimezone);
        $homeSlug = $teamSlugs[$home];
        $awaySlug = $teamSlugs[$away];
        $match = [
            'home_team' => $homeSlug,
            'away_team' => $awaySlug,
            'slug' => "{$homeSlug}-{$awaySlug}-".$startsAt->format('Y-m-d'),
            'stage' => 'group',
            'group' => $group,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'venue' => $venue ?: null,
            'status' => 'scheduled',
            'source' => 'Wikipedia 2026 FIFA World Cup group page, cross-checked against FIFA standings references',
        ];

        if (preg_match('/^(\d+)\s*[–-]\s*(\d+)$/u', normalize($score), $scoreParts) === 1) {
            $match['status'] = 'finished';
            $match['score'] = [
                'home' => (int) $scoreParts[1],
                'away' => (int) $scoreParts[2],
            ];
        }

        $matches[] = $match;
    }
}

if (count($matches) !== 72) {
    throw new RuntimeException('Quantidade inesperada de jogos extraidos: '.count($matches));
}

file_put_contents($outputPath, json_encode([
    'competition_slug' => 'copa-do-mundo-2026-fifa-snapshot',
    'source' => [
        'name' => '2026 FIFA World Cup group pages',
        'urls' => array_map(
            fn (string $letter): string => 'https://en.wikipedia.org/wiki/2026_FIFA_World_Cup_Group_'.strtoupper($letter),
            range('a', 'l'),
        ),
        'timezone' => 'America/Sao_Paulo',
        'generated_at' => (new DateTimeImmutable('now', $targetTimezone))->format(DateTimeInterface::ATOM),
    ],
    'matches' => $matches,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);

function text(DOMXPath $xpath, string $query, DOMNode $context): string
{
    $node = $xpath->query($query, $context)->item(0);

    return $node ? normalize($node->textContent) : '';
}

function normalize(string $value): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
}

function startsAtSaoPaulo(string $date, string $time, string $venue, DateTimeZone $targetTimezone): DateTimeImmutable
{
    if (! preg_match('/^(\d{4}-\d{2}-\d{2})$/', $date)) {
        throw new RuntimeException("Data invalida: {$date}");
    }

    if (! preg_match('/(\d{1,2}):(\d{2})\s*([ap])\.m\.(?:\s*UTC([−-])(\d{1,2})(?::?(\d{2}))?)?/iu', $time, $parts)) {
        throw new RuntimeException("Horario invalido: {$time}");
    }

    $hour = (int) $parts[1];
    $minute = (int) $parts[2];
    $period = strtolower($parts[3]);
    if ($period === 'p' && $hour !== 12) {
        $hour += 12;
    }

    if ($period === 'a' && $hour === 12) {
        $hour = 0;
    }

    if (isset($parts[4], $parts[5]) && $parts[4] !== '' && $parts[5] !== '') {
        $offsetSign = $parts[4] === '−' || $parts[4] === '-' ? '-' : '+';
        $offsetHour = (int) $parts[5];
        $offsetMinute = isset($parts[6]) && $parts[6] !== '' ? (int) $parts[6] : 0;
        $sourceTimezone = new DateTimeZone(sprintf('%s%02d:%02d', $offsetSign, $offsetHour, $offsetMinute));
    } else {
        $sourceTimezone = timezoneFromVenue($venue);
    }

    return (new DateTimeImmutable(sprintf('%s %02d:%02d:00', $date, $hour, $minute), $sourceTimezone))
        ->setTimezone($targetTimezone);
}

function timezoneFromVenue(string $venue): DateTimeZone
{
    $venueTimezones = [
        'Arrowhead Stadium' => 'America/Chicago',
        'AT&T Stadium' => 'America/Chicago',
        'BC Place' => 'America/Vancouver',
        'BMO Field' => 'America/Toronto',
        'Estadio Akron' => 'America/Mexico_City',
        'Estadio Azteca' => 'America/Mexico_City',
        'Estadio BBVA' => 'America/Monterrey',
        'Gillette Stadium' => 'America/New_York',
        'Hard Rock Stadium' => 'America/New_York',
        'Levi\'s Stadium' => 'America/Los_Angeles',
        'Lincoln Financial Field' => 'America/New_York',
        'Lumen Field' => 'America/Los_Angeles',
        'Mercedes-Benz Stadium' => 'America/New_York',
        'MetLife Stadium' => 'America/New_York',
        'NRG Stadium' => 'America/Chicago',
        'Rose Bowl' => 'America/Los_Angeles',
        'SoFi Stadium' => 'America/Los_Angeles',
    ];

    foreach ($venueTimezones as $needle => $timezone) {
        if (str_contains($venue, $needle)) {
            return new DateTimeZone($timezone);
        }
    }

    throw new RuntimeException("Nao foi possivel definir timezone para o estadio: {$venue}");
}
