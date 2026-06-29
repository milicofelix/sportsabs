<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupAnalysesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_group_analyses_page(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
            'season' => '2026',
            'metadata' => [
                'format' => [
                    'qualified_third_place_count' => 8,
                ],
            ],
        ]);
        $holanda = $this->team($competition, 'Holanda', 'holanda', 1, 7, 6, 10, 4, played: 3);
        $japao = $this->team($competition, 'Japão', 'japao', 2, 5, 4, 7, 3, played: 3);
        $suecia = $this->team($competition, 'Suécia', 'suecia', 3, 4, 0, 7, 7, played: 3);
        $tunisia = $this->team($competition, 'Tunísia', 'tunisia', 4, 0, -10, 2, 12, played: 3);

        GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $japao->id,
            'away_team_id' => $suecia->id,
            'slug' => 'japao-suecia-2026-06-24',
            'stage' => 'group',
            'group_name' => 'Grupo F',
            'starts_at' => '2026-06-24 16:00:00',
            'status' => 'scheduled',
        ]);
        GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $holanda->id,
            'away_team_id' => $tunisia->id,
            'slug' => 'holanda-tunisia-2026-06-24',
            'stage' => 'group',
            'group_name' => 'Grupo F',
            'starts_at' => '2026-06-24 20:00:00',
            'status' => 'scheduled',
        ]);

        $this->get('/analises?competition='.$competition->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('GroupAnalyses')
                ->where('competition.slug', 'copa-teste')
                ->where('groups.0.group', 'Grupo F')
                ->where('groups.0.teams.2.status', 'Índice técnico')
                ->where('groups.0.teams.3.status', 'Eliminado')
            );
    }

    public function test_it_marks_early_group_winner_as_confirmed(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
            'season' => '2026',
            'metadata' => [
                'format' => [
                    'qualified_third_place_count' => 8,
                ],
            ],
        ]);

        $this->team($competition, 'México', 'mexico', 1, 7, 4, 4, 0, 'Grupo A', played: 3);
        $this->team($competition, 'Coreia', 'coreia', 2, 4, 0, 2, 2, 'Grupo A', played: 3);
        $this->team($competition, 'Tchéquia', 'tchequia', 3, 2, -1, 2, 3, 'Grupo A', played: 3);
        $this->team($competition, 'África do Sul', 'africa-do-sul', 4, 1, -3, 1, 4, 'Grupo A', played: 3);

        $this->get('/analises?competition='.$competition->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('groups.0.tone', 'confirmado')
                ->where('groups.0.teams.0.status', '1º confirmado')
                ->where('groups.0.teams.2.status', 'Índice técnico')
            );
    }

    private function team(Competition $competition, string $name, string $slug, int $position, int $points, int $goalDifference, int $goalsFor, int $goalsAgainst, string $group = 'Grupo F', int $played = 2): Team
    {
        return Team::query()->create([
            'competition_id' => $competition->id,
            'name' => $name,
            'slug' => $slug,
            'short_name' => strtoupper(substr($slug, 0, 3)),
            'group_name' => $group,
            'metadata' => [
                'standing' => [
                    'position' => $position,
                    'played' => $played,
                    'wins' => $points >= 3 ? 1 : 0,
                    'draws' => $points % 3,
                    'losses' => $position === 4 ? 2 : 0,
                    'goals_for' => $goalsFor,
                    'goals_against' => $goalsAgainst,
                    'goal_difference' => $goalDifference,
                    'fair_play_points' => 0,
                    'points' => $points,
                ],
            ],
        ]);
    }
}
