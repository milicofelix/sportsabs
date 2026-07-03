<?php

namespace Tests\Feature;

use App\Models\Competition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SportsEventsFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_world_cup_event_lists_existing_world_cup_editions(): void
    {
        Competition::query()->create([
            'name' => 'Copa do Mundo 2026',
            'slug' => 'copa-do-mundo-2026-fifa-snapshot',
            'sport' => 'football',
            'season' => '2026',
        ]);

        $this->get('/jogos?event=copa-do-mundo')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Matches')
                ->where('filters.event', 'copa-do-mundo')
                ->where('competitions.0.slug', 'copa-do-mundo-2026-fifa-snapshot')
            );
    }

    public function test_empty_event_renders_without_records(): void
    {
        Competition::query()->create([
            'name' => 'Copa do Mundo 2026',
            'slug' => 'copa-do-mundo-2026-fifa-snapshot',
            'sport' => 'football',
            'season' => '2026',
        ]);

        $this->get('/classificacao?event=campeonato-paulista')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Standings')
                ->where('filters.event', 'campeonato-paulista')
                ->where('competition', null)
                ->where('competitions', [])
                ->where('standings', [])
            );
    }
}
