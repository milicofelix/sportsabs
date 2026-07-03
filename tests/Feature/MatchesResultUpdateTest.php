<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchesResultUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_updates_and_clears_group_match_scores_from_matches_page(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
        ]);
        $brasil = $this->createTeam($competition, 'Brasil', 'brasil', 4, 2);
        $escocia = $this->createTeam($competition, 'Escocia', 'escocia', 3, 2);
        $match = GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $escocia->id,
            'away_team_id' => $brasil->id,
            'slug' => 'escocia-brasil-2026-06-24',
            'stage' => 'group',
            'group_name' => 'Grupo C',
            'starts_at' => '2026-06-24 00:00:00',
            'status' => 'scheduled',
        ]);

        $this->post("/jogos/{$match->slug}/placar", [
            'home_score' => 1,
            'away_score' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'slug' => $match->slug,
            'status' => 'finished',
            'home_score' => 1,
            'away_score' => 2,
        ]);
        $this->assertSame(7, Team::query()->where('slug', 'brasil')->firstOrFail()->metadata['standing']['points']);

        $this->post("/jogos/{$match->slug}/placar", [
            'home_score' => null,
            'away_score' => null,
        ])->assertRedirect();

        $this->assertDatabaseHas('matches', [
            'slug' => $match->slug,
            'status' => 'scheduled',
            'home_score' => null,
            'away_score' => null,
        ]);
        $this->assertSame(4, Team::query()->where('slug', 'brasil')->firstOrFail()->metadata['standing']['points']);
    }

    public function test_it_blocks_score_updates_for_historical_competitions(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Historica',
            'slug' => 'copa-historica',
            'sport' => 'football',
            'season' => '1998',
        ]);
        $brasil = $this->createTeam($competition, 'Brasil', 'brasil', 0, 0);
        $franca = $this->createTeam($competition, 'Franca', 'franca', 0, 0);
        $match = GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $brasil->id,
            'away_team_id' => $franca->id,
            'slug' => 'brasil-franca-1998-07-12',
            'stage' => 'final',
            'starts_at' => '1998-07-12 16:00:00',
            'status' => 'finished',
            'home_score' => 0,
            'away_score' => 3,
        ]);

        $this->post("/jogos/{$match->slug}/placar", [
            'home_score' => 3,
            'away_score' => 0,
        ])->assertSessionHasErrors('score');

        $this->assertDatabaseHas('matches', [
            'slug' => $match->slug,
            'home_score' => 0,
            'away_score' => 3,
        ]);
    }

    public function test_it_updates_goal_events_and_assists_for_a_finished_match(): void
    {
        $competition = Competition::query()->create([
            'name' => 'Copa Teste',
            'slug' => 'copa-teste',
            'sport' => 'football',
        ]);
        $brasil = $this->createTeam($competition, 'Brasil', 'brasil', 4, 2);
        $japao = $this->createTeam($competition, 'Japao', 'japao', 1, 2);
        $vinicius = $this->createPlayer($brasil, 'Vinicius Junior', 'Atacante');
        $bruno = $this->createPlayer($brasil, 'Bruno Guimaraes', 'Meio-campista');
        $endo = $this->createPlayer($japao, 'Wataru Endo', 'Meio-campista');
        $kubo = $this->createPlayer($japao, 'Takefusa Kubo', 'Atacante');
        $match = GameMatch::query()->create([
            'competition_id' => $competition->id,
            'home_team_id' => $brasil->id,
            'away_team_id' => $japao->id,
            'slug' => 'brasil-japao-2026-06-29',
            'stage' => 'round_of_32',
            'starts_at' => '2026-06-29 14:00:00',
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 1,
        ]);

        $this->post("/jogos/{$match->slug}/eventos", [
            'entries' => [
                ['player_id' => $vinicius->id, 'goals' => 2, 'assists' => 0],
                ['player_id' => $bruno->id, 'goals' => 0, 'assists' => 1],
                ['player_id' => $endo->id, 'goals' => 1, 'assists' => 0],
                ['player_id' => $kubo->id, 'goals' => 0, 'assists' => 1],
            ],
        ])->assertRedirect();

        $this->assertSame(3, $match->events()->where('type', 'goal')->count());
        $this->assertDatabaseHas('match_events', [
            'match_id' => $match->id,
            'team_id' => $brasil->id,
            'player_id' => $vinicius->id,
            'type' => 'goal',
            'player_name' => 'Vinicius Junior',
        ]);
        $this->assertSame('Bruno Guimaraes', $match->events()->where('player_id', $vinicius->id)->firstOrFail()->metadata['assist']);

        $this->post("/jogos/{$match->slug}/eventos", [
            'entries' => [
                ['player_id' => $vinicius->id, 'goals' => 1, 'assists' => 0],
            ],
        ])->assertSessionHasErrors('events');
    }

    private function createTeam(Competition $competition, string $name, string $slug, int $points, int $played): Team
    {
        return Team::query()->create([
            'competition_id' => $competition->id,
            'name' => $name,
            'slug' => $slug,
            'short_name' => strtoupper(substr($slug, 0, 3)),
            'group_name' => 'Grupo C',
            'metadata' => [
                'standing' => [
                    'position' => $points >= 4 ? 1 : 3,
                    'played' => $played,
                    'wins' => 1,
                    'draws' => $points === 4 ? 1 : 0,
                    'losses' => $points === 3 ? 1 : 0,
                    'goals_for' => $points,
                    'goals_against' => 1,
                    'goal_difference' => $points - 1,
                    'fair_play_points' => 0,
                    'points' => $points,
                ],
            ],
        ]);
    }

    private function createPlayer(Team $team, string $name, string $position): Player
    {
        return Player::query()->create([
            'team_id' => $team->id,
            'name' => $name,
            'position' => $position,
        ]);
    }
}
