<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Player;
use App\Support\StatisticsLeaderboard;
use App\Support\StandingsCalculator;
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

        $worldCup2026 = Competition::query()->where('slug', 'copa-do-mundo-2026-fifa-snapshot')->firstOrFail();

        $this->assertSame(48, $worldCup2026->teams()->count());
        $this->assertSame(72, $worldCup2026->matches()->where('stage', 'group')->count());
        $this->assertSame(6, $worldCup2026->matches()->where('stage', 'round_of_32')->where('status', 'finished')->count());
        $this->assertDatabaseHas('matches', [
            'competition_id' => $worldCup2026->id,
            'slug' => 'knockout-j76',
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 1,
        ]);
        $this->assertDatabaseHas('matches', [
            'competition_id' => $worldCup2026->id,
            'slug' => 'knockout-j79',
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 0,
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Carlo Ancelotti',
            'position' => 'Treinador',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Lionel Messi',
            'position' => 'Atacante',
        ]);

        $this->assertArrayNotHasKey('standing', $worldCup2026->teams()->where('slug', 'brasil')->firstOrFail()->metadata);

        $standings = app(StandingsCalculator::class)->forCompetition($worldCup2026);
        $grupoC = $standings->get('Grupo C');
        $grupoA = $standings->get('Grupo A');

        $this->assertSame('brasil', $grupoC->first()['team']->slug);
        $this->assertSame(7, $grupoC->first()['points']);
        $this->assertSame('mexico', $grupoA->first()['team']->slug);
        $this->assertSame(9, $grupoA->first()['points']);

        $leaderboard = app(StatisticsLeaderboard::class);
        $topScorers = collect($leaderboard->topScorers($worldCup2026, 3))->pluck('goals', 'player_name');
        $topAssists = collect($leaderboard->topAssists($worldCup2026, 3))->pluck('assists', 'player_name');

        $this->assertSame(6, $topScorers['Kylian Mbappé']);
        $this->assertSame(6, $topScorers['Lionel Messi']);
        $this->assertSame(5, $topScorers['Erling Haaland']);
        $this->assertSame(5, $topAssists['Michael Olise']);
        $this->assertSame(4, $topAssists['Bruno Guimarães']);
        $this->assertSame(3, $topAssists['Alexander Isak']);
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
