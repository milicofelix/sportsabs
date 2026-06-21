<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\SportsDataImport;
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
