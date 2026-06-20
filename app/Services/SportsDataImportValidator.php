<?php

namespace App\Services;

use App\Support\SportsDataImportValidation;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SportsDataImportValidator
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function validate(array $payload): SportsDataImportValidation
    {
        $errors = [];

        if (! isset($payload['competition']) || ! is_array($payload['competition'])) {
            $errors[] = 'competition: objeto obrigatorio.';
        } else {
            $this->validateCompetition($payload['competition'], $errors);
        }

        if (! isset($payload['teams']) || ! is_array($payload['teams']) || $payload['teams'] === []) {
            $errors[] = 'teams: informe ao menos um time.';
        }

        if (! isset($payload['matches']) || ! is_array($payload['matches'])) {
            $errors[] = 'matches: lista obrigatoria.';
        }

        if ($errors !== []) {
            return new SportsDataImportValidation($errors);
        }

        $teamsByKey = $this->validateTeams($payload['teams'], $errors);
        $this->validateMatches($payload['matches'], $teamsByKey, $errors);

        return new SportsDataImportValidation($errors, count($teamsByKey), count($payload['matches']));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function assertValid(array $payload): SportsDataImportValidation
    {
        $validation = $this->validate($payload);

        if (! $validation->passes()) {
            throw new InvalidArgumentException($this->messageFor($validation));
        }

        return $validation;
    }

    private function messageFor(SportsDataImportValidation $validation): string
    {
        return 'JSON esportivo invalido:'.PHP_EOL.'- '.implode(PHP_EOL.'- ', $validation->errors());
    }

    /**
     * @param  array<string, mixed>  $competition
     * @param  array<int, string>  $errors
     */
    private function validateCompetition(array $competition, array &$errors): void
    {
        $this->requireString($competition, 'name', 'competition.name', $errors);
        $this->optionalDate($competition, 'starts_on', 'competition.starts_on', $errors);
        $this->optionalDate($competition, 'ends_on', 'competition.ends_on', $errors);
    }

    /**
     * @param  array<int, mixed>  $teams
     * @param  array<int, string>  $errors
     * @return array<string, true>
     */
    private function validateTeams(array $teams, array &$errors): array
    {
        $known = [];

        foreach ($teams as $index => $team) {
            if (! is_array($team)) {
                $errors[] = "teams.{$index}: deve ser um objeto.";
                continue;
            }

            $name = $this->requireString($team, 'name', "teams.{$index}.name", $errors);
            $slug = $this->optionalString($team, 'slug', "teams.{$index}.slug", $errors) ?? ($name ? Str::slug($name) : null);

            if ($slug) {
                if (isset($known[$slug])) {
                    $errors[] = "teams.{$index}.slug: time duplicado ({$slug}).";
                }

                $known[$slug] = true;
            }

            if (isset($team['players']) && ! is_array($team['players'])) {
                $errors[] = "teams.{$index}.players: deve ser uma lista.";
                continue;
            }

            foreach (($team['players'] ?? []) as $playerIndex => $player) {
                if (! is_array($player)) {
                    $errors[] = "teams.{$index}.players.{$playerIndex}: deve ser um objeto.";
                    continue;
                }

                $this->requireString($player, 'name', "teams.{$index}.players.{$playerIndex}.name", $errors);
            }
        }

        return $known;
    }

    /**
     * @param  array<int, mixed>  $matches
     * @param  array<string, true>  $teamsByKey
     * @param  array<int, string>  $errors
     */
    private function validateMatches(array $matches, array $teamsByKey, array &$errors): void
    {
        $knownSlugs = [];

        foreach ($matches as $index => $match) {
            if (! is_array($match)) {
                $errors[] = "matches.{$index}: deve ser um objeto.";
                continue;
            }

            $homeTeam = $this->requireString($match, 'home_team', "matches.{$index}.home_team", $errors);
            $awayTeam = $this->requireString($match, 'away_team', "matches.{$index}.away_team", $errors);

            foreach (['home_team' => $homeTeam, 'away_team' => $awayTeam] as $field => $teamSlug) {
                if ($teamSlug && ! isset($teamsByKey[$teamSlug])) {
                    $errors[] = "matches.{$index}.{$field}: time desconhecido ({$teamSlug}).";
                }
            }

            if ($homeTeam && $homeTeam === $awayTeam) {
                $errors[] = "matches.{$index}: mandante e visitante nao podem ser o mesmo time.";
            }

            $this->optionalDateTime($match, 'starts_at', "matches.{$index}.starts_at", $errors);

            $status = $this->optionalString($match, 'status', "matches.{$index}.status", $errors) ?? 'scheduled';
            $score = $match['score'] ?? [];

            if ($status === 'finished') {
                if (! is_array($score) || ! array_key_exists('home', $score) || ! array_key_exists('away', $score)) {
                    $errors[] = "matches.{$index}.score: jogos encerrados precisam de placar home/away.";
                }
            }

            if (is_array($score)) {
                $this->optionalNonNegativeInteger($score, 'home', "matches.{$index}.score.home", $errors);
                $this->optionalNonNegativeInteger($score, 'away', "matches.{$index}.score.away", $errors);
            }

            if (isset($match['events']) && ! is_array($match['events'])) {
                $errors[] = "matches.{$index}.events: deve ser uma lista.";
                continue;
            }

            foreach (($match['events'] ?? []) as $eventIndex => $event) {
                if (! is_array($event)) {
                    $errors[] = "matches.{$index}.events.{$eventIndex}: deve ser um objeto.";
                    continue;
                }

                $this->requireString($event, 'type', "matches.{$index}.events.{$eventIndex}.type", $errors);
                $team = $this->optionalString($event, 'team', "matches.{$index}.events.{$eventIndex}.team", $errors);

                if ($team && ! isset($teamsByKey[$team])) {
                    $errors[] = "matches.{$index}.events.{$eventIndex}.team: time desconhecido ({$team}).";
                }
            }

            $slug = $match['slug'] ?? ($homeTeam && $awayTeam ? Str::slug("{$homeTeam}-vs-{$awayTeam}-".($match['starts_at'] ?? $index)) : null);

            if ($slug) {
                if (isset($knownSlugs[$slug])) {
                    $errors[] = "matches.{$index}.slug: jogo duplicado ({$slug}).";
                }

                $knownSlugs[$slug] = true;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private function requireString(array $data, string $key, string $label, array &$errors): ?string
    {
        if (! isset($data[$key]) || ! is_string($data[$key]) || trim($data[$key]) === '') {
            $errors[] = "{$label}: texto obrigatorio.";

            return null;
        }

        return $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private function optionalString(array $data, string $key, string $label, array &$errors): ?string
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        if (! is_string($data[$key]) || trim($data[$key]) === '') {
            $errors[] = "{$label}: deve ser texto.";

            return null;
        }

        return $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private function optionalDate(array $data, string $key, string $label, array &$errors): void
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return;
        }

        if (! is_string($data[$key]) || date_create($data[$key]) === false) {
            $errors[] = "{$label}: data invalida.";
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private function optionalDateTime(array $data, string $key, string $label, array &$errors): void
    {
        $this->optionalDate($data, $key, $label, $errors);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private function optionalNonNegativeInteger(array $data, string $key, string $label, array &$errors): void
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return;
        }

        if (! is_int($data[$key]) || $data[$key] < 0) {
            $errors[] = "{$label}: deve ser inteiro maior ou igual a zero.";
        }
    }
}
