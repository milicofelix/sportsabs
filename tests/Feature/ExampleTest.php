<?php

namespace Tests\Feature;

use App\Models\Competition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_dashboard_returns_a_successful_response(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_dashboard_accepts_competition_query_context(): void
    {
        Competition::query()->create([
            'name' => 'Copa do Mundo 2022',
            'slug' => 'copa-do-mundo-2022',
            'sport' => 'football',
            'season' => '2022',
        ]);

        $this->get('/?competition=copa-do-mundo-2022')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('competition.slug', 'copa-do-mundo-2022')
            );
    }
}
