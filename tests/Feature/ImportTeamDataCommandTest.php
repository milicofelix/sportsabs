<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\SportsDataImport;
use App\Models\Team;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTeamDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_validates_a_team_json_file_without_persisting(): void
    {
        $this->createCompetition();

        $this->artisan('sports:import-team-json', [
            'path' => database_path('data/team-brasil-demo.json'),
            '--dry-run' => true,
        ])
            ->expectsOutput('JSON de time valido para importacao.')
            ->expectsOutput('Times: 1')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_VALIDATED,
            'teams_count' => 1,
            'matches_count' => 0,
        ]);
        $this->assertDatabaseMissing('teams', [
            'slug' => 'brasil',
        ]);
    }

    public function test_it_imports_a_team_json_file(): void
    {
        $this->createCompetition();

        $this->artisan('sports:import-team-json', [
            'path' => database_path('data/team-brasil-demo.json'),
        ])
            ->expectsOutput('Time importado: Brasil')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('teams', [
            'slug' => 'brasil',
            'name' => 'Brasil',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Vinicius Jr',
            'shirt_number' => 7,
        ]);
    }

    public function test_it_preserves_existing_standings_metadata_when_importing_roster(): void
    {
        $competition = $this->createCompetition();

        Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'Brasil',
            'slug' => 'brasil',
            'short_name' => 'BRA',
            'group_name' => 'Grupo C',
            'metadata' => [
                'standing' => [
                    'position' => 1,
                    'played' => 2,
                    'wins' => 1,
                    'draws' => 1,
                    'losses' => 0,
                    'goals_for' => 4,
                    'goals_against' => 1,
                    'goal_difference' => 3,
                    'fair_play_points' => -3,
                    'points' => 4,
                ],
            ],
        ]);

        $this->artisan('sports:import-team-json', [
            'path' => database_path('data/team-brasil-demo.json'),
        ])->assertExitCode(Command::SUCCESS);

        $metadata = Team::query()->where('slug', 'brasil')->firstOrFail()->metadata;

        $this->assertSame(4, $metadata['standing']['points']);
        $this->assertSame('#1fbf55', $metadata['primary_color']);
    }

    private function createCompetition(): Competition
    {
        return Competition::query()->create([
            'name' => 'Copa do Mundo 2026 - Snapshot FIFA',
            'slug' => 'copa-do-mundo-2026-fifa-snapshot',
            'sport' => 'football',
            'season' => '2026',
        ]);
    }
}
