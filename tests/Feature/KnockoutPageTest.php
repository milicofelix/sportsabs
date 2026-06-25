<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Team;
use App\Support\KnockoutBracket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnockoutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_knockout_page_and_advances_winner(): void
    {
        $competition = $this->createCompetition();

        $this->get('/mata-mata?competition='.$competition->slug)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Knockout')
                ->where('competition.slug', 'copa-teste')
                ->where('bracket.rounds.0.label', 'Segundas de final')
                ->where('bracket.rounds.1.label', 'Oitavas de final')
            );

        $this->post("/mata-mata/{$competition->slug}/placar", [
            'code' => 'J73',
            'home_score' => 2,
            'away_score' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'slug' => 'knockout-j73',
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 1,
        ]);

        $bracket = app(KnockoutBracket::class)->forCompetition($competition->refresh());
        $j90 = collect($bracket['matches'])->firstWhere('code', 'J90');

        $this->assertSame('coreia', $j90['home']['slug']);
    }

    public function test_it_does_not_resolve_third_place_slots_before_candidate_groups_are_complete(): void
    {
        $competition = $this->createCompetition();

        foreach ([
            ['Grupo C', 'escocia', 'Escocia', 3, 3],
            ['Grupo D', 'turquia', 'Turquia', 4, 0],
            ['Grupo E', 'alemanha', 'Alemanha', 1, 3],
            ['Grupo F', 'suecia', 'Suecia', 1, 3],
        ] as [$group, $slug, $name, $position, $points]) {
            Team::query()->create([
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
                        'draws' => 0,
                        'losses' => 1,
                        'goals_for' => $points,
                        'goals_against' => 1,
                        'goal_difference' => $points - 1,
                        'fair_play_points' => 0,
                        'points' => $points,
                    ],
                ],
            ]);
        }

        $bracket = app(KnockoutBracket::class)->forCompetition($competition);
        $j74 = collect($bracket['matches'])->firstWhere('code', 'J74');

        $this->assertNull($j74['home']);
        $this->assertNull($j74['away']);
    }

    public function test_it_resolves_early_group_winner_but_keeps_unconfirmed_opponent_open(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
        ]);

        foreach ([
            ['Grupo A', 'mexico', 'Mexico', 1, 6],
            ['Grupo A', 'coreia', 'Coreia', 2, 3],
            ['Grupo A', 'tchequia', 'Tchequia', 3, 1],
            ['Grupo A', 'africa-do-sul', 'Africa do Sul', 4, 1],
            ['Grupo C', 'brasil', 'Brasil', 1, 4],
            ['Grupo C', 'marrocos', 'Marrocos', 2, 4],
            ['Grupo C', 'escocia', 'Escocia', 3, 3],
            ['Grupo C', 'haiti', 'Haiti', 4, 0],
        ] as [$group, $slug, $name, $position, $points]) {
            Team::query()->create([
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
                        'losses' => $points === 0 ? 2 : 0,
                        'goals_for' => $points,
                        'goals_against' => 1,
                        'goal_difference' => $points - 1,
                        'fair_play_points' => 0,
                        'points' => $points,
                    ],
                ],
            ]);
        }

        $matches = collect(app(KnockoutBracket::class)->forCompetition($competition)['matches']);
        $j79 = $matches->firstWhere('code', 'J79');
        $j76 = $matches->firstWhere('code', 'J76');

        $this->assertSame('mexico', $j79['home']['slug']);
        $this->assertNull($j79['away']);
        $this->assertNull($j76['home']);
    }

    private function createCompetition(): Competition
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
        ]);

        foreach ([
            ['Grupo A', 'mexico', 'Mexico', 1, 6],
            ['Grupo A', 'coreia', 'Coreia', 2, 3],
            ['Grupo A', 'tchequia', 'Tchequia', 3, 1],
            ['Grupo A', 'africa-do-sul', 'Africa do Sul', 4, 0],
            ['Grupo B', 'canada', 'Canada', 1, 4],
            ['Grupo B', 'suica', 'Suica', 2, 4],
            ['Grupo B', 'catar', 'Catar', 3, 1],
            ['Grupo B', 'bosnia', 'Bosnia', 4, 0],
        ] as [$group, $slug, $name, $position, $points]) {
            Team::query()->create([
                'competition_id' => $competition->id,
                'name' => $name,
                'slug' => $slug,
                'short_name' => strtoupper(substr($slug, 0, 3)),
                'group_name' => $group,
                'metadata' => [
                    'standing' => [
                        'position' => $position,
                        'played' => 3,
                        'wins' => $points >= 3 ? 1 : 0,
                        'draws' => $points === 1 ? 1 : 0,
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

        return $competition;
    }
}
