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
        ]);
        $holanda = $this->team($competition, 'Holanda', 'holanda', 1, 4, 4, 7, 3);
        $japao = $this->team($competition, 'Japão', 'japao', 2, 4, 4, 6, 2);
        $suecia = $this->team($competition, 'Suécia', 'suecia', 3, 3, 0, 6, 6);
        $tunisia = $this->team($competition, 'Tunísia', 'tunisia', 4, 0, -8, 1, 9);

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
        ]);

        $this->team($competition, 'México', 'mexico', 1, 6, 3, 3, 0, 'Grupo A');
        $this->team($competition, 'Coreia', 'coreia', 2, 3, 0, 2, 2, 'Grupo A');
        $this->team($competition, 'Tchéquia', 'tchequia', 3, 1, -1, 2, 3, 'Grupo A');
        $this->team($competition, 'África do Sul', 'africa-do-sul', 4, 1, -2, 1, 3, 'Grupo A');

        $this->get('/analises?competition='.$competition->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('groups.0.tone', 'confirmado')
                ->where('groups.0.teams.0.status', '1º confirmado')
            );
    }

    private function team(Competition $competition, string $name, string $slug, int $position, int $points, int $goalDifference, int $goalsFor, int $goalsAgainst, string $group = 'Grupo F'): Team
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
                    'played' => 2,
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
