<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\MatchEvent;
use App\Models\Player;
use App\Models\Team;
use App\Support\RosterPlayersPayload;
use App\Support\SportsDataImportValidation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SportsDataImporter
{
    public function __construct(
        private readonly SportsDataImportValidator $validator,
        private readonly RosterPlayersPayload $rosterPlayersPayload,
    ) {
    }

    public function validate(string $path): SportsDataImportValidation
    {
        return $this->validator->assertValid($this->readPayload($path));
    }

    public function import(string $path): Competition
    {
        $payload = $this->readPayload($path);
        $this->validator->assertValid($payload);

        return DB::transaction(function () use ($payload): Competition {
            $competitionData = $payload['competition'];

            $competition = Competition::query()->updateOrCreate(
                ['slug' => $competitionData['slug'] ?? Str::slug($competitionData['name'])],
                [
                    'name' => $competitionData['name'],
                    'sport' => $competitionData['sport'] ?? 'football',
                    'season' => $competitionData['season'] ?? null,
                    'country' => $competitionData['country'] ?? null,
                    'starts_on' => $competitionData['starts_on'] ?? null,
                    'ends_on' => $competitionData['ends_on'] ?? null,
                    'metadata' => Arr::except($competitionData, [
                        'name',
                        'slug',
                        'sport',
                        'season',
                        'country',
                        'starts_on',
                        'ends_on',
                    ]),
                ],
            );

            $competition->teams()->delete();

            $teamsByKey = $this->createTeams($competition, $payload['teams']);
            $this->createMatches($competition, $teamsByKey, $payload['matches']);

            return $competition->refresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function readPayload(string $path): array
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("Arquivo JSON nao encontrado: {$path}");
        }

        $payload = json_decode(file_get_contents($path), true);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('JSON invalido para importacao esportiva.');
        }

        return $payload;
    }

    /**
     * @return array<string, Team>
     */
    private function createTeams(Competition $competition, array $teams): array
    {
        $created = [];

        foreach ($teams as $teamData) {
            $slug = $teamData['slug'] ?? Str::slug($teamData['name']);

            $team = Team::query()->create([
                'competition_id' => $competition->id,
                'name' => $teamData['name'],
                'slug' => $slug,
                'short_name' => $teamData['short_name'] ?? null,
                'country_code' => $teamData['country_code'] ?? null,
                'flag' => $teamData['flag'] ?? null,
                'crest_url' => $teamData['crest_url'] ?? null,
                'group_name' => $teamData['group'] ?? null,
                'metadata' => Arr::except($teamData, [
                    'name',
                    'slug',
                    'short_name',
                    'country_code',
                    'flag',
                    'crest_url',
                    'group',
                    'players',
                    'coach',
                ]),
            ]);

            foreach ($this->rosterPlayersPayload->fromTeamData($teamData) as $playerData) {
                Player::query()->create([
                    'team_id' => $team->id,
                    'name' => $playerData['name'],
                    'position' => $playerData['position'],
                    'shirt_number' => $playerData['shirt_number'],
                    'metadata' => $playerData['metadata'],
                ]);
            }

            $created[$slug] = $team;
        }

        return $created;
    }

    /**
     * @param  array<string, Team>  $teamsByKey
     */
    private function createMatches(Competition $competition, array $teamsByKey, array $matches): void
    {
        foreach ($matches as $matchData) {
            $home = $teamsByKey[$matchData['home_team']] ?? null;
            $away = $teamsByKey[$matchData['away_team']] ?? null;

            if (! $home || ! $away) {
                throw new InvalidArgumentException('Jogo com time desconhecido no JSON.');
            }

            $slug = $matchData['slug'] ?? Str::slug("{$home->slug}-vs-{$away->slug}-{$matchData['starts_at']}");
            $score = $matchData['score'] ?? [];
            $stats = $matchData['stats'] ?? [];

            $match = GameMatch::query()->create([
                'competition_id' => $competition->id,
                'home_team_id' => $home->id,
                'away_team_id' => $away->id,
                'slug' => $slug,
                'stage' => $matchData['stage'] ?? 'group',
                'group_name' => $matchData['group'] ?? $home->group_name,
                'starts_at' => $matchData['starts_at'] ?? null,
                'venue' => $matchData['venue'] ?? null,
                'status' => $matchData['status'] ?? 'scheduled',
                'home_score' => $score['home'] ?? null,
                'away_score' => $score['away'] ?? null,
                'home_possession' => $stats['possession']['home'] ?? null,
                'away_possession' => $stats['possession']['away'] ?? null,
                'home_shots' => $stats['shots']['home'] ?? null,
                'away_shots' => $stats['shots']['away'] ?? null,
                'lineups' => $matchData['lineups'] ?? null,
                'metadata' => Arr::except($matchData, [
                    'home_team',
                    'away_team',
                    'slug',
                    'stage',
                    'group',
                    'starts_at',
                    'venue',
                    'status',
                    'score',
                    'stats',
                    'events',
                    'lineups',
                ]),
            ]);

            foreach ($matchData['events'] ?? [] as $eventData) {
                $team = isset($eventData['team']) ? ($teamsByKey[$eventData['team']] ?? null) : null;

                MatchEvent::query()->create([
                    'match_id' => $match->id,
                    'team_id' => $team?->id,
                    'type' => $eventData['type'],
                    'minute' => $eventData['minute'] ?? null,
                    'player_name' => $eventData['player'] ?? null,
                    'metadata' => Arr::except($eventData, ['team', 'type', 'minute', 'player']),
                ]);
            }
        }
    }
}
