<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\SportsDataImport;
use App\Models\Team;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportTeamStatisticsDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_validates_a_team_statistics_json_file_without_persisting_players(): void
    {
        $this->createSouthAfricaTeam();

        $this->artisan('sports:import-team-statistics-json', [
            'path' => database_path('data/team-africa-do-sul-statistics.json'),
            '--dry-run' => true,
        ])
            ->expectsOutput('JSON de estatisticas do time valido para importacao.')
            ->expectsOutput('Times: 1')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_VALIDATED,
            'teams_count' => 1,
            'matches_count' => 0,
        ]);
        $this->assertDatabaseMissing('players', [
            'name' => 'Teboho Mokoena',
        ]);
    }

    public function test_it_imports_team_statistics_and_updates_the_statistics_leaderboard(): void
    {
        $this->createSouthAfricaTeam();

        $this->artisan('sports:import-team-statistics-json', [
            'path' => database_path('data/team-africa-do-sul-statistics.json'),
        ])
            ->expectsOutput('Estatisticas importadas: África do Sul')
            ->expectsOutput('Jogadores: 26')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('players', [
            'name' => 'Teboho Mokoena',
            'position' => 'Meio-campista',
        ]);
        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_IMPORTED,
            'teams_count' => 1,
            'matches_count' => 0,
        ]);

        $this->get('/estatisticas?competition=copa-do-mundo-2026-fifa-snapshot')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('topScorers.0.player_name', 'Teboho Mokoena')
                ->where('topScorers.0.goals', 1)
                ->where('topScorers.0.team.slug', 'africa-do-sul')
            );
    }

    private function createSouthAfricaTeam(): Team
    {
        $competition = Competition::query()->create([
            'name' => 'Copa do Mundo 2026 - Snapshot FIFA',
            'slug' => 'copa-do-mundo-2026-fifa-snapshot',
            'sport' => 'football',
            'season' => '2026',
        ]);

        return Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'África do Sul',
            'slug' => 'africa-do-sul',
            'short_name' => 'RSA',
            'country_code' => 'RSA',
            'flag' => '🇿🇦',
            'group_name' => 'Grupo A',
        ]);
    }
}
