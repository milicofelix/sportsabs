<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\Player;
use App\Models\Team;
use App\Support\SportsDataImportValidation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TeamStatisticsImporter
{
    public function validate(string $path): SportsDataImportValidation
    {
        $payload = $this->readPayload($path);
        $errors = $this->validatePayload($payload);

        if ($errors !== []) {
            throw new InvalidArgumentException('JSON de estatisticas do time invalido:'.PHP_EOL.'- '.implode(PHP_EOL.'- ', $errors));
        }

        return new SportsDataImportValidation([], 1, 0);
    }

    /**
     * @return array{team: Team, playersImported: int}
     */
    public function import(string $path): array
    {
        $payload = $this->readPayload($path);
        $this->validate($path);

        return DB::transaction(function () use ($payload): array {
            $competition = Competition::query()
                ->where('slug', $payload['competition_slug'])
                ->firstOrFail();
            $team = Team::query()
                ->where('competition_id', $competition->id)
                ->where('slug', $payload['team_slug'])
                ->firstOrFail();
            $playersImported = 0;

            foreach ($payload['statistics'] as $playerData) {
                $positionCode = strtoupper((string) ($playerData['position_code'] ?? $playerData['position'] ?? ''));
                $existing = $team->players()
                    ->whereRaw('LOWER(name) = ?', [Str::lower($playerData['name'])])
                    ->first();
                $metadata = [
                    ...($existing?->metadata ?? []),
                    'country_code' => $playerData['country_code'] ?? $team->country_code,
                    'statistics' => [
                        ...($existing?->metadata['statistics'] ?? []),
                        'rank' => (int) $playerData['rank'],
                        'goals' => (int) ($playerData['goals'] ?? 0),
                        'assists' => (int) ($playerData['assists'] ?? 0),
                        'minutes_played' => (int) ($playerData['minutes_played'] ?? 0),
                        'position_code' => $positionCode,
                    ],
                    ...Arr::except($playerData, [
                        'name',
                        'position',
                        'position_code',
                        'rank',
                        'country_code',
                        'goals',
                        'assists',
                        'minutes_played',
                    ]),
                ];

                if ($existing) {
                    $existing->update([
                        'position' => $existing->position ?: $this->positionLabel($positionCode),
                        'metadata' => $metadata,
                    ]);
                } else {
                    Player::query()->create([
                        'team_id' => $team->id,
                        'name' => $playerData['name'],
                        'position' => $this->positionLabel($positionCode),
                        'metadata' => $metadata,
                    ]);
                }

                $playersImported++;
            }

            $coach = $payload['coach'] ?? null;

            if (is_array($coach) && isset($coach['name']) && is_string($coach['name']) && trim($coach['name']) !== '') {
                $team->players()->updateOrCreate(
                    [
                        'name' => trim($coach['name']),
                        'position' => 'Treinador',
                    ],
                    [
                        'shirt_number' => null,
                        'metadata' => [
                            ...Arr::except($coach, ['name']),
                            'source_role' => 'coach',
                        ],
                    ],
                );
            }

            return [
                'team' => $team->refresh(),
                'playersImported' => $playersImported,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function readPayload(string $path): array
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("Arquivo JSON de estatisticas do time nao encontrado: {$path}");
        }

        $payload = json_decode(file_get_contents($path), true);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('JSON invalido para importacao de estatisticas do time.');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, string>
     */
    private function validatePayload(array $payload): array
    {
        $errors = [];

        if (! isset($payload['competition_slug']) || ! is_string($payload['competition_slug']) || trim($payload['competition_slug']) === '') {
            $errors[] = 'competition_slug: texto obrigatorio.';
        }

        $competition = isset($payload['competition_slug'])
            ? Competition::query()->where('slug', $payload['competition_slug'])->first()
            : null;

        if (! $competition) {
            $errors[] = 'competition_slug: competicao nao encontrada.';
        }

        if (! isset($payload['team_slug']) || ! is_string($payload['team_slug']) || trim($payload['team_slug']) === '') {
            $errors[] = 'team_slug: texto obrigatorio.';
        } elseif ($competition && ! $competition->teams()->where('slug', $payload['team_slug'])->exists()) {
            $errors[] = "team_slug: time nao encontrado ({$payload['team_slug']}).";
        }

        if (! isset($payload['statistics']) || ! is_array($payload['statistics']) || $payload['statistics'] === []) {
            $errors[] = 'statistics: informe ao menos um jogador.';

            return $errors;
        }

        if (isset($payload['coach']) && ! is_array($payload['coach'])) {
            $errors[] = 'coach: deve ser um objeto.';
        }

        if (isset($payload['coach']) && is_array($payload['coach']) && isset($payload['coach']['name']) && (! is_string($payload['coach']['name']) || trim($payload['coach']['name']) === '')) {
            $errors[] = 'coach.name: deve ser texto.';
        }

        foreach ($payload['statistics'] as $index => $player) {
            if (! is_array($player)) {
                $errors[] = "statistics.{$index}: deve ser um objeto.";
                continue;
            }

            if (! isset($player['name']) || ! is_string($player['name']) || trim($player['name']) === '') {
                $errors[] = "statistics.{$index}.name: texto obrigatorio.";
            }

            foreach (['rank', 'goals', 'assists', 'minutes_played'] as $field) {
                if (! array_key_exists($field, $player) || ! is_numeric($player[$field])) {
                    $errors[] = "statistics.{$index}.{$field}: numero obrigatorio.";
                }
            }
        }

        return $errors;
    }

    private function positionLabel(string $code): ?string
    {
        return match ($code) {
            'GK' => 'Goleiro',
            'DF' => 'Defensor',
            'MF' => 'Meio-campista',
            'FW' => 'Atacante',
            default => null,
        };
    }
}
