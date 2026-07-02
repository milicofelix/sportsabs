<?php

declare(strict_types=1);

if ($argc < 4) {
    fwrite(STDERR, "Uso: php scripts/build-world-cup-2006-rosters-json.php <squads-html> <competition-json> <output-json>\n");
    exit(1);
}

$htmlPath = $argv[1];
$competitionJsonPath = $argv[2];
$outputPath = $argv[3];
$competition = json_decode(file_get_contents($competitionJsonPath), true);

if (! is_array($competition)) {
    throw new RuntimeException('JSON da competicao invalido.');
}

$teams = [];
foreach ($competition['teams'] as $team) {
    $teams[$team['name']] = $team;
}

$englishToPortuguese = [
    'Angola' => 'Angola',
    'Argentina' => 'Argentina',
    'Australia' => 'Austrália',
    'Brazil' => 'Brasil',
    'Costa Rica' => 'Costa Rica',
    'Croatia' => 'Croácia',
    'Czech Republic' => 'Tchéquia',
    'Ecuador' => 'Equador',
    'England' => 'Inglaterra',
    'France' => 'França',
    'Germany' => 'Alemanha',
    'Ghana' => 'Gana',
    'Iran' => 'RI do Irã',
    'Italy' => 'Itália',
    'Ivory Coast' => 'Costa do Marfim',
    'Japan' => 'Japão',
    'Mexico' => 'México',
    'Netherlands' => 'Holanda',
    'Paraguay' => 'Paraguai',
    'Poland' => 'Polônia',
    'Portugal' => 'Portugal',
    'Saudi Arabia' => 'Arábia Saudita',
    'Serbia and Montenegro' => 'Sérvia e Montenegro',
    'South Korea' => 'República da Coreia',
    'Spain' => 'Espanha',
    'Sweden' => 'Suécia',
    'Switzerland' => 'Suíça',
    'Togo' => 'Togo',
    'Trinidad and Tobago' => 'Trinidad e Tobago',
    'Tunisia' => 'Tunísia',
    'Ukraine' => 'Ucrânia',
    'United States' => 'EUA',
];

$document = new DOMDocument();
libxml_use_internal_errors(true);
$document->loadHTML(file_get_contents($htmlPath));
libxml_clear_errors();
$xpath = new DOMXPath($document);
$payloadTeams = [];

foreach ($xpath->query('//h3[@id]') as $heading) {
    $englishName = str_replace('_', ' ', normalize($heading->getAttribute('id')));
    $teamName = $englishToPortuguese[$englishName] ?? null;

    if (! $teamName || ! isset($teams[$teamName])) {
        continue;
    }

    $table = nextElement($heading, 'table');

    if (! $table) {
        continue;
    }

    $players = [];
    foreach ($xpath->query('.//tr[contains(concat(" ", normalize-space(@class), " "), " nat-fs-player ")]', $table) as $row) {
        $cells = $xpath->query('./td|./th', $row);
        $shirt = normalize($cells->item(0)?->textContent ?? '');
        $position = normalize($cells->item(1)?->textContent ?? '');
        $name = normalizePlayerName($cells->item(2)?->textContent ?? '');

        if ($name === '') {
            continue;
        }

        $players[] = [
            'name' => $name,
            'position' => positionLabel($position),
            'shirt_number' => is_numeric($shirt) ? (int) $shirt : null,
            'source_position' => $position,
        ];
    }

    if ($players === []) {
        continue;
    }

    $coach = coachNameNear($table);

    $payloadTeams[] = [
        'name' => $teamName,
        'slug' => $teams[$teamName]['slug'],
        'short_name' => $teams[$teamName]['short_name'],
        'country_code' => $teams[$teamName]['country_code'],
        'flag' => $teams[$teamName]['flag'],
        'group' => $teams[$teamName]['group'],
        'coach' => $coach ? ['name' => $coach] : null,
        'source' => 'Wikipedia 2006 FIFA World Cup squads, final squad lists',
        'players' => $players,
    ];
}

if (count($payloadTeams) !== 32) {
    throw new RuntimeException('Quantidade inesperada de elencos: '.count($payloadTeams));
}

$playerCount = array_sum(array_map(fn (array $team): int => count($team['players']), $payloadTeams));

if ($playerCount !== 736) {
    throw new RuntimeException('Quantidade inesperada de jogadores: '.$playerCount);
}

file_put_contents($outputPath, json_encode([
    'competition_slug' => 'copa-do-mundo-2006',
    'source' => [
        'name' => '2006 FIFA World Cup squads',
        'url' => 'https://en.wikipedia.org/wiki/2006_FIFA_World_Cup_squads',
    ],
    'teams' => $payloadTeams,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);

function nextElement(DOMNode $node, string $tagName): ?DOMElement
{
    $current = $node->parentNode;

    while ($current = $current?->nextSibling) {
        if ($current instanceof DOMElement && strtolower($current->tagName) === $tagName) {
            return $current;
        }
    }

    return null;
}

function positionLabel(string $code): ?string
{
    $normalized = preg_replace('/^\d+/u', '', strtoupper($code)) ?? strtoupper($code);

    return match ($normalized) {
        'GK' => 'Goleiro',
        'DF' => 'Defensor',
        'MF' => 'Meio-campista',
        'FW' => 'Atacante',
        default => null,
    };
}

function coachNameNear(DOMElement $table): ?string
{
    $current = $table->previousSibling;

    while ($current) {
        if (! $current instanceof DOMElement) {
            $current = $current->previousSibling;
            continue;
        }

        if (strtolower($current->tagName) === 'h3') {
            return null;
        }

        $text = normalize($current->textContent);

        if (strtolower($current->tagName) !== 'p' || (! str_starts_with($text, 'Coach:') && ! str_starts_with($text, 'Head coach:'))) {
            $current = $current->previousSibling;
            continue;
        }

        $links = $current->getElementsByTagName('a');
        $lastLink = $links->item($links->length - 1);

        if ($lastLink instanceof DOMElement) {
            return normalize($lastLink->textContent);
        }

        return normalize(str_replace(['Coach:', 'Head coach:'], '', $current->textContent));
    }

    return null;
}

function normalizePlayerName(string $value): string
{
    $normalized = normalize($value);
    $normalized = preg_replace('/\s*\([^)]*\)/u', '', $normalized) ?? $normalized;

    return normalize($normalized);
}

function normalize(string $value): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
}
