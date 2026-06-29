<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_resolves_team_page_by_competition_query_when_slugs_repeat(): void
    {
        $worldCup2026 = Competition::query()->create([
            'name' => 'Copa do Mundo 2026',
            'slug' => 'copa-do-mundo-2026',
            'sport' => 'football',
            'season' => '2026',
        ]);
        $worldCup2022 = Competition::query()->create([
            'name' => 'Copa do Mundo 2022',
            'slug' => 'copa-do-mundo-2022',
            'sport' => 'football',
            'season' => '2022',
        ]);

        $brazil2026 = Team::query()->create([
            'competition_id' => $worldCup2026->id,
            'name' => 'Brasil',
            'slug' => 'brasil',
            'group_name' => 'Grupo C',
        ]);
        $brazil2022 = Team::query()->create([
            'competition_id' => $worldCup2022->id,
            'name' => 'Brasil',
            'slug' => 'brasil',
            'group_name' => 'Grupo G',
        ]);

        Player::query()->create([
            'team_id' => $brazil2026->id,
            'name' => 'Jogador 2026',
            'position' => 'Atacante',
            'shirt_number' => 9,
        ]);
        Player::query()->create([
            'team_id' => $brazil2022->id,
            'name' => 'Neymar',
            'position' => 'Atacante',
            'shirt_number' => 10,
        ]);

        $this->get('/times/brasil?competition=copa-do-mundo-2022')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Team')
                ->where('competition.slug', 'copa-do-mundo-2022')
                ->where('team.group_name', 'Grupo G')
                ->where('team.players.Atacante.0.name', 'Neymar')
            );
    }
}
