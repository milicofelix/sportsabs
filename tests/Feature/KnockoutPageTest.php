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

    public function test_it_accepts_penalty_score_when_knockout_match_is_tied(): void
    {
        $competition = $this->createCompetition();

        $this->post("/mata-mata/{$competition->slug}/placar", [
            'code' => 'J73',
            'home_score' => 1,
            'away_score' => 1,
            'home_penalty_score' => 4,
            'away_penalty_score' => 3,
        ])->assertRedirect();

        $match = $competition->matches()->where('slug', 'knockout-j73')->firstOrFail();

        $this->assertSame(1, $match->home_score);
        $this->assertSame(1, $match->away_score);
        $this->assertSame(['home' => 4, 'away' => 3], $match->metadata['penalty_score']);

        $bracket = app(KnockoutBracket::class)->forCompetition($competition->refresh());
        $j90 = collect($bracket['matches'])->firstWhere('code', 'J90');

        $this->assertSame('coreia', $j90['home']['slug']);
    }

    public function test_it_allows_knockout_score_to_be_edited_after_first_save(): void
    {
        $competition = $this->createCompetition();

        $this->post("/mata-mata/{$competition->slug}/placar", [
            'code' => 'J73',
            'home_score' => 1,
            'away_score' => 0,
        ])->assertRedirect();

        $this->post("/mata-mata/{$competition->slug}/placar", [
            'code' => 'J73',
            'home_score' => 1,
            'away_score' => 1,
            'home_penalty_score' => 2,
            'away_penalty_score' => 4,
        ])->assertRedirect();

        $match = $competition->matches()->where('slug', 'knockout-j73')->firstOrFail();

        $this->assertSame(1, $match->home_score);
        $this->assertSame(1, $match->away_score);
        $this->assertSame(['home' => 2, 'away' => 4], $match->metadata['penalty_score']);

        $bracket = app(KnockoutBracket::class)->forCompetition($competition->refresh());
        $j90 = collect($bracket['matches'])->firstWhere('code', 'J90');

        $this->assertSame('suica', $j90['home']['slug']);
    }

    public function test_it_does_not_mutate_group_standings_when_knockout_score_is_saved(): void
    {
        $competition = $this->createCompetition();
        $before = Team::query()->where('slug', 'coreia')->firstOrFail()->metadata['standing'];

        $this->post("/mata-mata/{$competition->slug}/placar", [
            'code' => 'J73',
            'home_score' => 2,
            'away_score' => 1,
        ])->assertRedirect();

        $after = Team::query()->where('slug', 'coreia')->firstOrFail()->metadata['standing'];

        $this->assertSame($before, $after);
    }

    public function test_it_blocks_knockout_score_updates_for_historical_competitions(): void
    {
        $competition = $this->createCompetition();
        $competition->update(['season' => '1998']);

        $this->post("/mata-mata/{$competition->slug}/placar", [
            'code' => 'J73',
            'home_score' => 2,
            'away_score' => 1,
        ])->assertSessionHasErrors('score');

        $this->assertDatabaseMissing('matches', [
            'competition_id' => $competition->id,
            'slug' => 'knockout-j73',
        ]);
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

    public function test_it_allocates_current_qualified_third_place_teams_without_repeating_them(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
        ]);

        foreach ([
            'A' => [['mexico', 'Mexico', 7, 4], ['coreia', 'Coreia', 4, 1], ['coreia-terceira', 'Coreia 3', 3, -1], ['africa-do-sul', 'Africa do Sul', 1, -4]],
            'B' => [['canada', 'Canada', 7, 6], ['suica', 'Suica', 5, 3], ['bosnia', 'Bosnia', 4, -1], ['catar', 'Catar', 0, -8]],
            'C' => [['brasil', 'Brasil', 7, 6], ['marrocos', 'Marrocos', 7, 3], ['escocia', 'Escocia', 3, -3], ['haiti', 'Haiti', 0, -6]],
            'D' => [['eua', 'EUA', 6, 4], ['australia', 'Australia', 4, 0], ['paraguai', 'Paraguai', 4, -2], ['turquia', 'Turquia', 3, -2]],
            'E' => [['alemanha', 'Alemanha', 6, 6], ['costa-do-marfim', 'Costa do Marfim', 6, 2], ['equador', 'Equador', 4, 0], ['curacau', 'Curacao', 1, -8]],
            'F' => [['holanda', 'Holanda', 7, 6], ['japao', 'Japao', 5, 4], ['suecia', 'Suecia', 4, 0], ['tunisia', 'Tunisia', 0, -10]],
            'G' => [['nova-zelandia', 'Nova Zelandia', 4, 1], ['belgica', 'Belgica', 4, 1], ['ira', 'Ira', 3, 0], ['egito', 'Egito', 2, -2]],
            'H' => [['espanha', 'Espanha', 5, 2], ['arabia-saudita', 'Arabia Saudita', 4, 1], ['uruguai', 'Uruguai', 2, -1], ['cabo-verde', 'Cabo Verde', 2, -2]],
            'I' => [['franca', 'Franca', 7, 5], ['noruega', 'Noruega', 6, 4], ['senegal', 'Senegal', 3, 2], ['iraque', 'Iraque', 1, -6]],
            'J' => [['argentina', 'Argentina', 6, 3], ['austria', 'Austria', 6, 2], ['argelia', 'Argelia', 3, -2], ['jordania', 'Jordania', 3, -3]],
            'K' => [['colombia', 'Colombia', 7, 4], ['portugal', 'Portugal', 5, 2], ['congo', 'Congo', 4, 1], ['uzbequistao', 'Uzbequistao', 0, -7]],
            'L' => [['inglaterra', 'Inglaterra', 6, 4], ['croacia', 'Croacia', 4, 1], ['gana', 'Gana', 4, 0], ['panama', 'Panama', 2, -5]],
        ] as $group => $teams) {
            foreach ($teams as $index => [$slug, $name, $points, $goalDifference]) {
                $this->createStandingTeam($competition, "Grupo {$group}", $slug, $name, $index + 1, $points, $goalDifference);
            }
        }

        $matches = collect(app(KnockoutBracket::class)->forCompetition($competition)['matches']);
        $j79 = $matches->firstWhere('code', 'J79');
        $j77 = $matches->firstWhere('code', 'J77');

        $this->assertSame('mexico', $j79['home']['slug']);
        $this->assertSame('equador', $j79['away']['slug']);
        $this->assertSame('franca', $j77['home']['slug']);
        $this->assertSame('suecia', $j77['away']['slug']);

        $thirdPlaceAwaySlugs = $matches
            ->whereIn('code', ['J74', 'J77', 'J79', 'J80', 'J81', 'J82', 'J85', 'J87'])
            ->pluck('away.slug')
            ->all();

        $this->assertSameSize($thirdPlaceAwaySlugs, array_unique($thirdPlaceAwaySlugs));
    }

    private function createStandingTeam(Competition $competition, string $group, string $slug, string $name, int $position, int $points, int $goalDifference): void
    {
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
                    'wins' => intdiv($points, 3),
                    'draws' => $points % 3,
                    'losses' => 0,
                    'goals_for' => 5 + $goalDifference,
                    'goals_against' => 5,
                    'goal_difference' => $goalDifference,
                    'fair_play_points' => 0,
                    'points' => $points,
                ],
            ],
        ]);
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
