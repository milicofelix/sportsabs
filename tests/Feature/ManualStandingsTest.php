<?php

namespace Tests\Feature;

use App\Models\Competition;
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
}
