<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Support\SportsDataImportValidation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MatchDataImporter
{
    public function __construct(
        private readonly MatchResultUpdater $matchResultUpdater,
    ) {
    }

    public function validate(string $path): SportsDataImportValidation
    {
        $payload = $this->readPayload($path);
        $errors = $this->validatePayload($payload);

        if ($errors !== []) {
            throw new InvalidArgumentException('JSON de jogos invalido:'.PHP_EOL.'- '.implode(PHP_EOL.'- ', $errors));
        }

        return new SportsDataImportValidation([], 0, count($payload['matches']));
    }

    public function import(string $path): int
    {
        $payload = $this->readPayload($path);
        $this->validate($path);

        return DB::transaction(function () use ($payload): int {
            $competition = Competition::query()
                ->where('slug', $payload['competition_slug'])
                ->firstOrFail();
            $teams = $competition->teams()->get()->keyBy('slug');
            $imported = 0;

            foreach ($payload['matches'] as $matchData) {
                $home = $teams[$matchData['home_team']];
                $away = $teams[$matchData['away_team']];
                $slug = $matchData['slug'] ?? Str::slug("{$home->slug}-{$away->slug}-".($matchData['starts_at'] ?? now()->toDateString()));
                $existing = GameMatch::query()
                    ->where('competition_id', $competition->id)
                    ->where('slug', $slug)
                    ->first();
                $score = $matchData['score'] ?? [];
                $status = $matchData['status'] ?? $existing?->status ?? 'scheduled';

                $match = GameMatch::query()->updateOrCreate(
                    [
                        'competition_id' => $competition->id,
                        'slug' => $slug,
                    ],
                    [
                        'home_team_id' => $home->id,
                        'away_team_id' => $away->id,
                        'stage' => $matchData['stage'] ?? $existing?->stage ?? 'group',
                        'group_name' => $matchData['group'] ?? $existing?->group_name ?? $home->group_name,
                        'starts_at' => $matchData['starts_at'] ?? $existing?->starts_at,
                        'venue' => $matchData['venue'] ?? $existing?->venue,
                        'home_possession' => $matchData['stats']['possession']['home'] ?? $existing?->home_possession,
                        'away_possession' => $matchData['stats']['possession']['away'] ?? $existing?->away_possession,
                        'home_shots' => $matchData['stats']['shots']['home'] ?? $existing?->home_shots,
                        'away_shots' => $matchData['stats']['shots']['away'] ?? $existing?->away_shots,
                        'lineups' => $matchData['lineups'] ?? $existing?->lineups,
                        'metadata' => [
                            ...($existing?->metadata ?? []),
                            ...Arr::except($matchData, [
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
                                'lineups',
                            ]),
                        ],
                    ],
                );

                $this->matchResultUpdater->update(
                    $match,
                    $status === 'finished' ? ($score['home'] ?? null) : null,
                    $status === 'finished' ? ($score['away'] ?? null) : null,
                    'match json import',
                );
                $imported++;
            }

            return $imported;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function readPayload(string $path): array
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("Arquivo JSON de jogos nao encontrado: {$path}");
        }

        $payload = json_decode(file_get_contents($path), true);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('JSON invalido para importacao de jogos.');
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

        if (! isset($payload['matches']) || ! is_array($payload['matches']) || $payload['matches'] === []) {
            $errors[] = 'matches: informe ao menos um jogo.';

            return $errors;
        }

        $teams = $competition?->teams()->pluck('slug')->flip() ?? collect();

        foreach ($payload['matches'] as $index => $match) {
            if (! is_array($match)) {
                $errors[] = "matches.{$index}: deve ser um objeto.";
                continue;
            }

            foreach (['home_team', 'away_team'] as $field) {
                if (! isset($match[$field]) || ! is_string($match[$field]) || trim($match[$field]) === '') {
                    $errors[] = "matches.{$index}.{$field}: texto obrigatorio.";
                } elseif (! $teams->has($match[$field])) {
                    $errors[] = "matches.{$index}.{$field}: time nao encontrado ({$match[$field]}).";
                }
            }

            if (($match['home_team'] ?? null) === ($match['away_team'] ?? null)) {
                $errors[] = "matches.{$index}: mandante e visitante nao podem ser o mesmo time.";
            }

            if (($match['status'] ?? 'scheduled') === 'finished') {
                if (! isset($match['score']) || ! is_array($match['score']) || ! array_key_exists('home', $match['score']) || ! array_key_exists('away', $match['score'])) {
                    $errors[] = "matches.{$index}.score: jogos encerrados precisam de placar home/away.";
                }
            }
        }

        return $errors;
    }
}
