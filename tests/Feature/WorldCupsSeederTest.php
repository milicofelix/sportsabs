<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Player;
use Database\Seeders\WorldCupsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorldCupsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_populates_existing_world_cups_with_rosters_and_coaches(): void
    {
        $this->seed(WorldCupsSeeder::class);

        $this->assertSame(10, Competition::query()->count());

        $this->assertCoachCount('copa-do-mundo-2026-fifa-snapshot', 48);
        $this->assertCoachCount('copa-do-mundo-2022', 32);
        $this->assertCoachCount('copa-do-mundo-2018', 32);
        $this->assertCoachCount('copa-do-mundo-2014', 32);
        $this->assertCoachCount('copa-do-mundo-2010', 32);
        $this->assertCoachCount('copa-do-mundo-2006', 32);
        $this->assertCoachCount('copa-do-mundo-2002', 32);
        $this->assertCoachCount('copa-do-mundo-1998', 32);
        $this->assertCoachCount('copa-do-mundo-1994', 24);
        $this->assertCoachCount('copa-do-mundo-1990', 24);

        $this->assertDatabaseHas('players', [
            'name' => 'Lionel Scaloni',
            'position' => 'Treinador',
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-2014',
            'country' => 'Brasil',
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-2010',
            'country' => 'África do Sul',
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-2006',
            'country' => 'Alemanha',
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-2002',
            'country' => 'Coreia do Sul e Japão',
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-1998',
            'country' => 'França',
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-1994',
            'country' => 'Estados Unidos',
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-1990',
            'country' => 'Itália',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Luiz Felipe Scolari',
            'position' => 'Treinador',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Aimé Jacquet',
            'position' => 'Treinador',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Carlos Alberto Parreira',
            'position' => 'Treinador',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Franz Beckenbauer',
            'position' => 'Treinador',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Didier Deschamps',
            'position' => 'Treinador',
        ]);
    }

    private function assertCoachCount(string $competitionSlug, int $expected): void
    {
        $competition = Competition::query()->where('slug', $competitionSlug)->firstOrFail();
        $coachCount = Player::query()
            ->whereHas('team', fn ($query) => $query->where('competition_id', $competition->id))
            ->where('position', 'Treinador')
            ->count();

        $this->assertSame($expected, $coachCount);
    }
}
