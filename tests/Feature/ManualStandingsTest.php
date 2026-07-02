<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;
use App\Support\StandingsPayload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualStandingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_standings_metadata_takes_precedence(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
            'metadata' => [
                'format' => [
                    'qualified_third_place_count' => 8,
                ],
            ],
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

        $standings = app(StandingsPayload::class)->forCompetition($competition);

        $this->assertSame(4, $standings['Grupo C'][0]['points']);
        $this->assertSame(-3, $standings['Grupo C'][0]['fair_play_points']);
        $this->assertSame(1, $standings['Grupo C'][0]['position']);
    }

    public function test_manual_standings_are_sorted_by_updated_points_before_imported_position(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
            'metadata' => [
                'format' => [
                    'qualified_third_place_count' => 8,
                ],
            ],
        ]);

        foreach ([
            ['EUA', 'eua', 1, 6, 5, 6],
            ['Austrália', 'australia', 2, 3, 0, 2],
            ['Paraguai', 'paraguai', 3, 6, -1, 3],
            ['Turquia', 'turquia', 4, 0, -4, 0],
        ] as [$name, $slug, $position, $points, $goalDifference, $goalsFor]) {
            Team::query()->create([
                'competition_id' => $competition->id,
                'name' => $name,
                'slug' => $slug,
                'group_name' => 'Grupo D',
                'metadata' => [
                    'standing' => [
                        'position' => $position,
                        'played' => 3,
                        'wins' => intdiv($points, 3),
                        'draws' => $points % 3,
                        'losses' => 0,
                        'goals_for' => $goalsFor,
                        'goals_against' => $goalsFor - $goalDifference,
                        'goal_difference' => $goalDifference,
                        'fair_play_points' => 0,
                        'points' => $points,
                    ],
                ],
            ]);
        }

        $standings = app(StandingsPayload::class)->forCompetition($competition);

        $this->assertSame('eua', $standings['Grupo D'][0]['team']['slug']);
        $this->assertSame('paraguai', $standings['Grupo D'][1]['team']['slug']);
        $this->assertSame('australia', $standings['Grupo D'][2]['team']['slug']);
    }

    public function test_standings_payload_marks_direct_third_place_and_eliminated_statuses(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
            'metadata' => [
                'format' => [
                    'qualified_third_place_count' => 8,
                ],
            ],
        ]);

        foreach ([
            ['México', 'mexico', 1, 7, 4, 4],
            ['Coreia', 'coreia', 2, 4, 0, 2],
            ['Tchéquia', 'tchequia', 3, 2, -1, 2],
            ['África do Sul', 'africa-do-sul', 4, 1, -3, 1],
        ] as [$name, $slug, $position, $points, $goalDifference, $goalsFor]) {
            Team::query()->create([
                'competition_id' => $competition->id,
                'name' => $name,
                'slug' => $slug,
                'group_name' => 'Grupo A',
                'metadata' => [
                    'standing' => [
                        'position' => $position,
                        'played' => 3,
                        'wins' => intdiv($points, 3),
                        'draws' => $points % 3,
                        'losses' => 0,
                        'goals_for' => $goalsFor,
                        'goals_against' => $goalsFor - $goalDifference,
                        'goal_difference' => $goalDifference,
                        'fair_play_points' => 0,
                        'points' => $points,
                    ],
                ],
            ]);
        }

        $standings = app(StandingsPayload::class)->forCompetition($competition);

        $this->assertSame('direct', $standings['Grupo A'][0]['qualification_status']);
        $this->assertSame('Classifica', $standings['Grupo A'][1]['qualification_label']);
        $this->assertSame('third_qualified', $standings['Grupo A'][2]['qualification_status']);
        $this->assertSame('Índice técnico', $standings['Grupo A'][2]['qualification_label']);
        $this->assertSame('eliminated', $standings['Grupo A'][3]['qualification_status']);
        $this->assertSame('Eliminado', $standings['Grupo A'][3]['qualification_label']);
    }

    public function test_world_cup_2022_standings_ignore_knockout_matches(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa do Mundo 2022',
            'slug' => 'copa-do-mundo-2022',
            'sport' => 'football',
            'season' => '2022',
        ]);

        $holanda = Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'Holanda',
            'slug' => 'holanda',
            'group_name' => 'Grupo A',
        ]);
        $senegal = Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'Senegal',
            'slug' => 'senegal',
            'group_name' => 'Grupo A',
        ]);
        $eua = Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'EUA',
            'slug' => 'eua',
            'group_name' => 'Grupo B',
        ]);

        GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $senegal->id,
            'away_team_id' => $holanda->id,
            'slug' => 'senegal-holanda',
            'stage' => 'group',
            'status' => 'finished',
            'home_score' => 0,
            'away_score' => 2,
        ]);
        GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $holanda->id,
            'away_team_id' => $eua->id,
            'slug' => 'holanda-eua',
            'stage' => 'round_of_16',
            'status' => 'finished',
            'home_score' => 3,
            'away_score' => 1,
        ]);

        $standings = app(StandingsPayload::class)->forCompetition($competition);

        $this->assertSame(1, $standings['Grupo A'][0]['played']);
        $this->assertSame(3, $standings['Grupo A'][0]['points']);
    }

    public function test_world_cup_2022_marks_only_top_two_as_qualified(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa do Mundo 2022',
            'slug' => 'copa-do-mundo-2022',
            'sport' => 'football',
            'season' => '2022',
        ]);

        foreach ([
            ['Holanda', 'holanda', 1, 7],
            ['Senegal', 'senegal', 2, 6],
            ['Equador', 'equador', 3, 4],
            ['Catar', 'catar', 4, 0],
        ] as [$name, $slug, $position, $points]) {
            Team::query()->create([
                'competition_id' => $competition->id,
                'name' => $name,
                'slug' => $slug,
                'group_name' => 'Grupo A',
                'metadata' => [
                    'standing' => [
                        'position' => $position,
                        'played' => 3,
                        'wins' => intdiv($points, 3),
                        'draws' => $points % 3,
                        'losses' => 0,
                        'goals_for' => $points,
                        'goals_against' => 0,
                        'goal_difference' => $points,
                        'fair_play_points' => 0,
                        'points' => $points,
                    ],
                ],
            ]);
        }

        $standings = app(StandingsPayload::class)->forCompetition($competition);

        $this->assertSame('direct', $standings['Grupo A'][0]['qualification_status']);
        $this->assertSame('direct', $standings['Grupo A'][1]['qualification_status']);
        $this->assertSame('eliminated', $standings['Grupo A'][2]['qualification_status']);
        $this->assertSame('Eliminado', $standings['Grupo A'][2]['qualification_label']);
    }

    public function test_world_cup_1994_marks_four_best_third_place_teams_as_qualified(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa do Mundo 1994',
            'slug' => 'copa-do-mundo-1994',
            'sport' => 'football',
            'season' => '1994',
            'metadata' => [
                'format' => [
                    'qualified_third_place_count' => 4,
                ],
            ],
        ]);

        foreach ([
            ['Grupo A', 'Romênia', 'romenia', 1, 6, 0, 5],
            ['Grupo A', 'Suíça', 'suica', 2, 4, 1, 5],
            ['Grupo A', 'EUA', 'eua', 3, 4, 0, 3],
            ['Grupo A', 'Colômbia', 'colombia', 4, 3, -1, 4],
            ['Grupo B', 'Brasil', 'brasil', 1, 7, 5, 6],
            ['Grupo B', 'Suécia', 'suecia', 2, 5, 2, 6],
            ['Grupo B', 'Rússia', 'russia', 3, 3, 1, 7],
            ['Grupo B', 'Camarões', 'camaroes', 4, 1, -8, 3],
            ['Grupo C', 'Espanha', 'espanha', 1, 5, 2, 6],
            ['Grupo C', 'Alemanha', 'alemanha', 2, 5, 1, 5],
            ['Grupo C', 'Coreia', 'coreia', 3, 3, 0, 4],
            ['Grupo C', 'Bolívia', 'bolivia', 4, 1, -3, 1],
            ['Grupo D', 'Nigéria', 'nigeria', 1, 6, 4, 6],
            ['Grupo D', 'Argentina', 'argentina', 2, 6, 3, 6],
            ['Grupo D', 'Bulgária', 'bulgaria', 3, 6, 3, 6],
            ['Grupo D', 'Grécia', 'grecia', 4, 0, -10, 0],
            ['Grupo E', 'México', 'mexico', 1, 4, 0, 3],
            ['Grupo E', 'Irlanda', 'irlanda', 2, 4, 0, 2],
            ['Grupo E', 'Itália', 'italia', 3, 4, 0, 2],
            ['Grupo E', 'Noruega', 'noruega', 4, 4, 0, 1],
            ['Grupo F', 'Arábia Saudita', 'arabia-saudita', 1, 6, 1, 4],
            ['Grupo F', 'Holanda', 'holanda', 2, 6, 1, 4],
            ['Grupo F', 'Bélgica', 'belgica', 3, 6, 1, 2],
            ['Grupo F', 'Marrocos', 'marrocos', 4, 0, -3, 2],
        ] as [$group, $name, $slug, $position, $points, $goalDifference, $goalsFor]) {
            Team::query()->create([
                'competition_id' => $competition->id,
                'name' => $name,
                'slug' => $slug,
                'group_name' => $group,
                'metadata' => [
                    'standing' => [
                        'position' => $position,
                        'played' => 3,
                        'wins' => intdiv($points, 3),
                        'draws' => $points % 3,
                        'losses' => 3 - intdiv($points, 3) - ($points % 3),
                        'goals_for' => $goalsFor,
                        'goals_against' => $goalsFor - $goalDifference,
                        'goal_difference' => $goalDifference,
                        'fair_play_points' => 0,
                        'points' => $points,
                    ],
                ],
            ]);
        }

        $standings = app(StandingsPayload::class)->forCompetition($competition);

        $this->assertSame('third_qualified', $standings['Grupo A'][2]['qualification_status']);
        $this->assertSame('third_qualified', $standings['Grupo D'][2]['qualification_status']);
        $this->assertSame('third_qualified', $standings['Grupo E'][2]['qualification_status']);
        $this->assertSame('third_qualified', $standings['Grupo F'][2]['qualification_status']);
        $this->assertSame('eliminated', $standings['Grupo B'][2]['qualification_status']);
        $this->assertSame('eliminated', $standings['Grupo C'][2]['qualification_status']);
    }

    public function test_standings_calculator_respects_competition_points_for_win(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa do Mundo 1990',
            'slug' => 'copa-do-mundo-1990',
            'sport' => 'football',
            'season' => '1990',
            'metadata' => [
                'format' => [
                    'points_for_win' => 2,
                ],
            ],
        ]);

        $italy = Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'Itália',
            'slug' => 'italia',
            'group_name' => 'Grupo A',
        ]);
        $austria = Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'Áustria',
            'slug' => 'austria',
            'group_name' => 'Grupo A',
        ]);

        GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $italy->id,
            'away_team_id' => $austria->id,
            'slug' => 'italia-austria-1990-06-09',
            'stage' => 'group',
            'group_name' => 'Grupo A',
            'starts_at' => '1990-06-09 16:00:00',
            'status' => 'finished',
            'home_score' => 1,
            'away_score' => 0,
        ]);

        $standings = app(StandingsPayload::class)->forCompetition($competition);

        $this->assertSame(2, $standings['Grupo A'][0]['points']);
        $this->assertSame(0, $standings['Grupo A'][1]['points']);
    }
}
