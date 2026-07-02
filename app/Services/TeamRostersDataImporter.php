<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\Player;
use App\Models\Team;
use App\Support\RosterPlayersPayload;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TeamRostersDataImporter
{
    public function __construct(
        private readonly RosterPlayersPayload $rosterPlayersPayload,
    ) {
    }

    /**
     * @return array{teams: int, players: int}
     */
    public function validate(string $path): array
    {
        $payload = $this->readPayload($path);
        $errors = $this->validatePayload($payload);

        if ($errors !== []) {
            throw new InvalidArgumentException('JSON de elencos invalido:'.PHP_EOL.'- '.implode(PHP_EOL.'- ', $errors));
        }

        return [
            'teams' => count($payload['teams']),
            'players' => collect($payload['teams'])->sum(fn (array $team) => count($this->rosterPlayersPayload->fromTeamData($team))),
        ];
    }

    /**
     * @return array{competition: Competition, teams: int, players: int}
     */
    public function import(string $path): array
    {
        $payload = $this->readPayload($path);
        $summary = $this->validate($path);

        return DB::transaction(function () use ($payload, $summary): array {
            $competition = Competition::query()
                ->where('slug', $payload['competition_slug'])
                ->firstOrFail();

            foreach ($payload['teams'] as $teamData) {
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
                        'short_name' => $teamData['short_name'] ?? $existing?->short_name,
                        'country_code' => $teamData['country_code'] ?? $existing?->country_code,
                        'flag' => $teamData['flag'] ?? $existing?->flag,
                        'crest_url' => $teamData['crest_url'] ?? $existing?->crest_url,
                        'group_name' => $teamData['group'] ?? $teamData['group_name'] ?? $existing?->group_name,
                        'metadata' => $metadata,
                    ],
                );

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

            return [
                'competition' => $competition->refresh(),
                'teams' => $summary['teams'],
                'players' => $summary['players'],
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function readPayload(string $path): array
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("Arquivo JSON de elencos nao encontrado: {$path}");
        }

        $payload = json_decode(file_get_contents($path), true);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('JSON invalido para importacao de elencos.');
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

        if (! isset($payload['teams']) || ! is_array($payload['teams']) || $payload['teams'] === []) {
            $errors[] = 'teams: informe ao menos um time.';

            return $errors;
        }

        $seen = [];

        foreach ($payload['teams'] as $teamIndex => $team) {
            if (! is_array($team)) {
                $errors[] = "teams.{$teamIndex}: deve ser um objeto.";
                continue;
            }

            if (! isset($team['name']) || ! is_string($team['name']) || trim($team['name']) === '') {
                $errors[] = "teams.{$teamIndex}.name: texto obrigatorio.";
            }

            $slug = $team['slug'] ?? (isset($team['name']) && is_string($team['name']) ? Str::slug($team['name']) : null);

            if (! $slug) {
                $errors[] = "teams.{$teamIndex}.slug: texto obrigatorio.";
            } elseif (isset($seen[$slug])) {
                $errors[] = "teams.{$teamIndex}.slug: time duplicado ({$slug}).";
            } else {
                $seen[$slug] = true;
            }

            if (! isset($team['players']) || ! is_array($team['players']) || $team['players'] === []) {
                $errors[] = "teams.{$teamIndex}.players: informe ao menos um jogador.";
                continue;
            }

            if (isset($team['coach']) && ! is_array($team['coach'])) {
                $errors[] = "teams.{$teamIndex}.coach: deve ser um objeto.";
            }

            if (isset($team['coach']) && is_array($team['coach']) && isset($team['coach']['name']) && (! is_string($team['coach']['name']) || trim($team['coach']['name']) === '')) {
                $errors[] = "teams.{$teamIndex}.coach.name: deve ser texto.";
            }

            foreach ($team['players'] as $playerIndex => $player) {
                if (! is_array($player)) {
                    $errors[] = "teams.{$teamIndex}.players.{$playerIndex}: deve ser um objeto.";
                    continue;
                }

                if (! isset($player['name']) || ! is_string($player['name']) || trim($player['name']) === '') {
                    $errors[] = "teams.{$teamIndex}.players.{$playerIndex}.name: texto obrigatorio.";
                }
            }
        }

        return $errors;
    }
}
