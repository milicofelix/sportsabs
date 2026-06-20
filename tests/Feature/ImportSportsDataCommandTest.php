<?php

namespace Tests\Feature;

use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportSportsDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_a_valid_sports_json_file(): void
    {
        $path = $this->writeJsonFile($this->validPayload());

        $this->artisan('sports:import-json', ['path' => $path])
            ->expectsOutput('Importacao concluida: Copa Teste')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('competitions', ['slug' => 'copa-teste']);
        $this->assertDatabaseCount('teams', 2);
        $this->assertDatabaseCount('players', 2);
        $this->assertDatabaseCount('matches', 1);
        $this->assertDatabaseCount('match_events', 1);
        $this->assertDatabaseHas('sports_data_imports', [
            'status' => 'imported',
            'dry_run' => false,
            'teams_count' => 2,
            'matches_count' => 1,
            'error_message' => null,
        ]);
    }

    public function test_dry_run_validates_without_persisting_data(): void
    {
        $path = $this->writeJsonFile($this->validPayload());

        $this->artisan('sports:import-json', ['path' => $path, '--dry-run' => true])
            ->expectsOutput('JSON valido para importacao.')
            ->expectsOutput('Times: 2')
            ->expectsOutput('Jogos: 1')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseCount('competitions', 0);
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('matches', 0);
        $this->assertDatabaseHas('sports_data_imports', [
            'status' => 'validated',
            'dry_run' => true,
            'teams_count' => 2,
            'matches_count' => 1,
            'error_message' => null,
        ]);
    }

    public function test_it_rejects_matches_with_unknown_teams_before_importing(): void
    {
        $payload = $this->validPayload();
        $payload['matches'][0]['away_team'] = 'time-fantasma';
        $path = $this->writeJsonFile($payload);

        $this->artisan('sports:import-json', ['path' => $path])
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('competitions', 0);
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('matches', 0);
        $this->assertDatabaseHas('sports_data_imports', [
            'status' => 'failed',
            'dry_run' => false,
            'teams_count' => 0,
            'matches_count' => 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'competition' => [
                'name' => 'Copa Teste',
                'slug' => 'copa-teste',
                'sport' => 'football',
                'season' => '2026',
                'starts_on' => '2026-06-01',
                'ends_on' => '2026-06-30',
            ],
            'teams' => [
                [
                    'name' => 'Brasil',
                    'slug' => 'brasil',
                    'players' => [
                        ['name' => 'Jogador Brasil', 'position' => 'Atacantes', 'shirt_number' => 9],
                    ],
                ],
                [
                    'name' => 'Japao',
                    'slug' => 'japao',
                    'players' => [
                        ['name' => 'Jogador Japao', 'position' => 'Meias', 'shirt_number' => 8],
                    ],
                ],
            ],
            'matches' => [
                [
                    'home_team' => 'brasil',
                    'away_team' => 'japao',
                    'slug' => 'brasil-vs-japao',
                    'starts_at' => '2026-06-12 16:00:00',
                    'status' => 'finished',
                    'score' => ['home' => 2, 'away' => 1],
                    'events' => [
                        ['team' => 'brasil', 'type' => 'goal', 'minute' => 12, 'player' => 'Jogador Brasil'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeJsonFile(array $payload): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sports-import-');
        file_put_contents($path, json_encode($payload, JSON_THROW_ON_ERROR));

        $this->beforeApplicationDestroyed(function () use ($path): void {
            if (file_exists($path)) {
                unlink($path);
            }
        });

        return $path;
    }
}
