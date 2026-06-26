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

    public function test_it_imports_missing_group_stage_matches_patch(): void
    {
        $this->artisan('sports:import-json', [
            'path' => database_path('data/world-cup-2026-fifa-snapshot.json'),
        ])->assertExitCode(Command::SUCCESS);

        $this->artisan('sports:import-match-json', [
            'path' => database_path('data/match-world-cup-2026-missing-group-stage.json'),
        ])
            ->expectsOutput('Jogos importados: 22')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseHas('matches', [
            'slug' => 'equador-alemanha-2026-06-25',
            'stage' => 'group',
            'status' => 'scheduled',
        ]);
        $this->assertDatabaseHas('matches', [
            'slug' => 'japao-suecia-2026-06-25',
            'stage' => 'group',
            'status' => 'scheduled',
        ]);

        $groupTotals = GameMatch::query()
            ->where('stage', 'group')
            ->selectRaw('group_name, count(*) as total')
            ->groupBy('group_name')
            ->pluck('total', 'group_name')
            ->all();

        $this->assertCount(12, $groupTotals);
        $this->assertSame(array_fill_keys(array_keys($groupTotals), 6), $groupTotals);
    }

    public function test_it_replaces_group_stage_matches_and_clears_manual_standings(): void
    {
        $this->artisan('sports:import-json', [
            'path' => database_path('data/world-cup-2026-fifa-snapshot.json'),
        ])->assertExitCode(Command::SUCCESS);

        $competition = Competition::query()->where('slug', 'copa-do-mundo-2026-fifa-snapshot')->firstOrFail();
        $mexico = Team::query()->where('slug', 'mexico')->firstOrFail();
        $africaDoSul = Team::query()->where('slug', 'africa-do-sul')->firstOrFail();

        GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $africaDoSul->id,
            'away_team_id' => $mexico->id,
            'slug' => 'africa-do-sul-mexico-2026-06-24',
            'stage' => 'group',
            'group_name' => 'Grupo A',
            'starts_at' => '2026-06-24 00:00:00',
            'status' => 'scheduled',
        ]);

        $expectedDeletedMatches = GameMatch::query()->where('stage', 'group')->count();

        $this->artisan('sports:import-match-json', [
            'path' => database_path('data/match-world-cup-2026-official-group-stage.json'),
            '--replace-group-stage' => true,
        ])
            ->expectsOutput("Jogos de grupo substituidos: {$expectedDeletedMatches}")
            ->expectsOutput('Classificacao manual removida para recalculo pelos placares.')
            ->expectsOutput('Jogos importados: 72')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseMissing('matches', [
            'slug' => 'africa-do-sul-mexico-2026-06-24',
        ]);
        $this->assertDatabaseHas('matches', [
            'slug' => 'equador-alemanha-2026-06-25',
            'stage' => 'group',
            'starts_at' => '2026-06-25 17:00:00',
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 1,
        ]);
        $this->assertSame(72, GameMatch::query()->where('stage', 'group')->count());
        $this->assertArrayNotHasKey('standing', Team::query()->where('slug', 'mexico')->firstOrFail()->metadata);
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
