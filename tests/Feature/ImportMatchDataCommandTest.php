<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\SportsDataImport;
use App\Models\Team;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportMatchDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_a_match_result_and_updates_manual_standings(): void
    {
        $competition = $this->createCompetitionWithTeams();
        $brasil = Team::query()->where('slug', 'brasil')->firstOrFail();
        $escocia = Team::query()->where('slug', 'escocia')->firstOrFail();

        GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $escocia->id,
            'away_team_id' => $brasil->id,
            'slug' => 'escocia-brasil-2026-06-24',
            'stage' => 'group',
            'group_name' => 'Grupo C',
            'starts_at' => '2026-06-24 00:00:00',
            'status' => 'scheduled',
        ]);

        $this->artisan('sports:import-match-json', [
            'path' => database_path('data/match-escocia-brasil-result.json'),
        ])
            ->expectsOutput('Jogos importados: 1')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('matches', [
            'slug' => 'escocia-brasil-2026-06-24',
            'status' => 'finished',
            'home_score' => 1,
            'away_score' => 2,
        ]);
        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_IMPORTED,
            'matches_count' => 1,
        ]);

        $brasilStanding = Team::query()->where('slug', 'brasil')->firstOrFail()->metadata['standing'];
        $escociaStanding = Team::query()->where('slug', 'escocia')->firstOrFail()->metadata['standing'];

        $this->assertSame(7, $brasilStanding['points']);
        $this->assertSame(3, $brasilStanding['played']);
        $this->assertSame(2, $brasilStanding['wins']);
        $this->assertSame(3, $escociaStanding['played']);
        $this->assertSame(2, $escociaStanding['losses']);
    }

    private function createCompetitionWithTeams(): Competition
    {
        $competition = Competition::query()->create([
            'name' => 'Copa do Mundo 2026 - Snapshot FIFA',
            'slug' => 'copa-do-mundo-2026-fifa-snapshot',
            'sport' => 'football',
            'season' => '2026',
        ]);

        Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'Brasil',
            'slug' => 'brasil',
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

        Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'Escocia',
            'slug' => 'escocia',
            'group_name' => 'Grupo C',
            'metadata' => [
                'standing' => [
                    'position' => 3,
                    'played' => 2,
                    'wins' => 1,
                    'draws' => 0,
                    'losses' => 1,
                    'goals_for' => 1,
                    'goals_against' => 1,
                    'goal_difference' => 0,
                    'fair_play_points' => -4,
                    'points' => 3,
                ],
            ],
        ]);

        return $competition;
    }
}
