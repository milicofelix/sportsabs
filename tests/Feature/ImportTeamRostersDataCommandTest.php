<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\SportsDataImport;
use App\Models\Team;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTeamRostersDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_validates_team_rosters_json_without_persisting_players(): void
    {
        $this->createCompetitionFromSnapshot();

        $this->artisan('sports:import-team-rosters-json', [
            'path' => database_path('data/team-rosters-world-cup-2026-remaining.json'),
            '--dry-run' => true,
        ])
            ->expectsOutput('JSON de elencos valido para importacao.')
            ->expectsOutput('Times: 43')
            ->expectsOutput('Jogadores: 1161')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_VALIDATED,
            'teams_count' => 43,
            'matches_count' => 0,
        ]);
        $this->assertDatabaseMissing('players', [
            'name' => 'Raúl Rangel',
        ]);
    }

    public function test_it_imports_remaining_world_cup_rosters(): void
    {
        $this->createCompetitionFromSnapshot();

        $this->artisan('sports:import-team-rosters-json', [
            'path' => database_path('data/team-rosters-world-cup-2026-remaining.json'),
        ])
            ->expectsOutput('Elencos importados: Copa do Mundo 2026')
            ->expectsOutput('Times: 43')
            ->expectsOutput('Jogadores: 1161')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('players', [
            'name' => 'Raúl Rangel',
            'position' => 'Goleiros',
            'shirt_number' => 1,
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Matt Turner',
            'position' => 'Goleiros',
            'shirt_number' => 1,
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Javier Aguirre',
            'position' => 'Treinador',
            'shirt_number' => null,
        ]);
        $this->assertSame(27, Team::query()->where('slug', 'mexico')->firstOrFail()->players()->count());
        $this->assertSame(27, Team::query()->where('slug', 'eua')->firstOrFail()->players()->count());
    }

    private function createCompetitionFromSnapshot(): Competition
    {
        $snapshot = json_decode(file_get_contents(database_path('data/world-cup-2026-fifa-snapshot.json')), true);
        $competition = Competition::query()->create([
            'name' => $snapshot['competition']['name'],
            'slug' => $snapshot['competition']['slug'],
            'sport' => $snapshot['competition']['sport'],
            'season' => $snapshot['competition']['season'],
        ]);

        foreach ($snapshot['teams'] as $team) {
            Team::query()->create([
                'competition_id' => $competition->id,
                'name' => $team['name'],
                'slug' => $team['slug'],
                'short_name' => $team['short_name'] ?? null,
                'country_code' => $team['country_code'] ?? null,
                'flag' => $team['flag'] ?? null,
                'group_name' => $team['group'] ?? null,
                'metadata' => [
                    'standing' => $team['standing'] ?? [],
                ],
            ]);
        }

        return $competition;
    }
}
