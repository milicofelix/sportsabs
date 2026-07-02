<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\Player;
use App\Models\Team;
use App\Support\RosterPlayersPayload;
use App\Support\SportsDataImportValidation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TeamDataImporter
{
    public function __construct(
        private readonly RosterPlayersPayload $rosterPlayersPayload,
    ) {
    }

    public function validate(string $path): SportsDataImportValidation
    {
        $payload = $this->readPayload($path);
        $errors = $this->validatePayload($payload);

        if ($errors !== []) {
            throw new InvalidArgumentException('JSON de time invalido:'.PHP_EOL.'- '.implode(PHP_EOL.'- ', $errors));
        }

        return new SportsDataImportValidation([], 1, 0);
    }

    public function import(string $path): Team
    {
        $payload = $this->readPayload($path);
        $this->validate($path);

        return DB::transaction(function () use ($payload): Team {
            $competition = Competition::query()
                ->where('slug', $payload['competition_slug'])
                ->firstOrFail();
            $teamData = $payload['team'];
            $slug = $teamData['slug'] ?? Str::slug($teamData['name']);
            $existing = Team::query()
                ->where('competition_id', $competition->id)
                ->where('slug', $slug)
                ->first();
            $metadata = [
                ...($existing?->metadata ?? []),
                ...Arr::except($teamData, [
                    'name',
                    'slug',
                    'short_name',
                    'country_code',
                    'flag',
                    'crest_url',
                    'group',
                    'group_name',
                    'players',
                    'coach',
                ]),
            ];

            $team = Team::query()->updateOrCreate(
                [
                    'competition_id' => $competition->id,
                    'slug' => $slug,
                ],
                [
                    'name' => $teamData['name'],
                    'short_name' => $teamData['short_name'] ?? null,
                    'country_code' => $teamData['country_code'] ?? null,
                    'flag' => $teamData['flag'] ?? null,
                    'crest_url' => $teamData['crest_url'] ?? null,
                    'group_name' => $teamData['group'] ?? $teamData['group_name'] ?? null,
                    'metadata' => $metadata,
                ],
            );

            if (array_key_exists('players', $teamData)) {
                $team->players()->delete();

                foreach ($this->rosterPlayersPayload->fromTeamData($teamData) as $playerData) {
                    Player::query()->create([
                        'team_id' => $team->id,
                        'name' => $playerData['name'],
                        'position' => $playerData['position'],
                        'shirt_number' => $playerData['shirt_number'],
                        'metadata' => $playerData['metadata'],
                    ]);
                }
            }

            return $team->refresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function readPayload(string $path): array
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("Arquivo JSON de time nao encontrado: {$path}");
        }

        $payload = json_decode(file_get_contents($path), true);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('JSON invalido para importacao de time.');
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
        } elseif (! Competition::query()->where('slug', $payload['competition_slug'])->exists()) {
            $errors[] = "competition_slug: competicao nao encontrada ({$payload['competition_slug']}).";
        }

        if (! isset($payload['team']) || ! is_array($payload['team'])) {
            $errors[] = 'team: objeto obrigatorio.';

            return $errors;
        }

        $team = $payload['team'];

        if (! isset($team['name']) || ! is_string($team['name']) || trim($team['name']) === '') {
            $errors[] = 'team.name: texto obrigatorio.';
        }

        if (isset($team['slug']) && (! is_string($team['slug']) || trim($team['slug']) === '')) {
            $errors[] = 'team.slug: deve ser texto.';
        }

        if (isset($team['players']) && ! is_array($team['players'])) {
            $errors[] = 'team.players: deve ser uma lista.';
        }

        foreach (($team['players'] ?? []) as $index => $player) {
            if (! is_array($player)) {
                $errors[] = "team.players.{$index}: deve ser um objeto.";
                continue;
            }

            if (! isset($player['name']) || ! is_string($player['name']) || trim($player['name']) === '') {
                $errors[] = "team.players.{$index}.name: texto obrigatorio.";
            }
        }

        return $errors;
    }
}
