<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\SportsDataImport;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SportsDataImportsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_the_imports_history_page(): void
    {
        SportsDataImport::query()->create([
            'source_path' => database_path('data/world-cup-2026-demo.json'),
            'source_hash' => str_repeat('a', 64),
            'status' => SportsDataImport::STATUS_VALIDATED,
            'dry_run' => true,
            'teams_count' => 4,
            'matches_count' => 6,
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        $this->get('/importacoes')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('SportsDataImports')
                ->where('summary.total', 1)
                ->where('summary.validated', 1)
                ->where('imports.0.status', SportsDataImport::STATUS_VALIDATED)
                ->where('imports.0.teams_count', 4)
                ->where('jsonContract.version', '1.0')
                ->where('jsonContract.sections.0.title', 'Raiz do arquivo')
                ->where('sources.0.key', 'world-cup-2026-fifa-snapshot')
            );
    }

    public function test_it_validates_a_known_source_from_the_interface(): void
    {
        $this->post('/importacoes/validar', [
            'source' => 'world-cup-2026-demo',
        ])->assertRedirect();

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_VALIDATED,
            'dry_run' => true,
            'teams_count' => 4,
            'matches_count' => 6,
        ]);
    }

    public function test_it_imports_a_known_source_from_the_interface(): void
    {
        $this->post('/importacoes/importar', [
            'source' => 'world-cup-2026-demo',
        ])->assertRedirect();

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_IMPORTED,
            'dry_run' => false,
            'teams_count' => 4,
            'matches_count' => 6,
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-2026',
        ]);
    }

    public function test_it_validates_an_uploaded_json_file_from_the_interface(): void
    {
        Storage::fake('local');

        $this->post('/importacoes/upload/validar', [
            'json_file' => $this->uploadedWorldCupJson(),
        ])->assertRedirect();

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_VALIDATED,
            'dry_run' => true,
            'teams_count' => 4,
            'matches_count' => 6,
        ]);
        $this->assertDatabaseCount('competitions', 0);
    }

    public function test_it_imports_an_uploaded_json_file_from_the_interface(): void
    {
        Storage::fake('local');

        $this->post('/importacoes/upload/importar', [
            'json_file' => $this->uploadedWorldCupJson(),
        ])->assertRedirect();

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_IMPORTED,
            'dry_run' => false,
            'teams_count' => 4,
            'matches_count' => 6,
        ]);
        $this->assertDatabaseHas('competitions', [
            'slug' => 'copa-do-mundo-2026',
        ]);
    }

    public function test_it_validates_an_uploaded_team_json_file_from_the_interface(): void
    {
        Storage::fake('local');
        $this->createCompetition();

        $this->post('/importacoes/times/validar', [
            'team_json_file' => $this->uploadedTeamJson(),
        ])->assertRedirect();

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_VALIDATED,
            'dry_run' => true,
            'teams_count' => 1,
            'matches_count' => 0,
        ]);
        $this->assertDatabaseMissing('teams', [
            'slug' => 'brasil',
        ]);
    }

    public function test_it_imports_an_uploaded_team_json_file_from_the_interface(): void
    {
        Storage::fake('local');
        $this->createCompetition();

        $this->post('/importacoes/times/importar', [
            'team_json_file' => $this->uploadedTeamJson(),
        ])->assertRedirect();

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_IMPORTED,
            'dry_run' => false,
            'teams_count' => 1,
            'matches_count' => 0,
        ]);
        $this->assertDatabaseHas('teams', [
            'slug' => 'brasil',
            'name' => 'Brasil',
            'short_name' => 'BRA',
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Alisson',
            'shirt_number' => 1,
        ]);
    }

    public function test_it_imports_an_uploaded_team_statistics_json_file_from_the_interface(): void
    {
        Storage::fake('local');
        $competition = $this->createCompetition();
        Team::query()->create([
            'competition_id' => $competition->id,
            'name' => 'África do Sul',
            'slug' => 'africa-do-sul',
            'short_name' => 'RSA',
            'country_code' => 'RSA',
            'group_name' => 'Grupo A',
        ]);

        $this->post('/importacoes/times/estatisticas/importar', [
            'team_statistics_json_file' => $this->uploadedTeamStatisticsJson(),
        ])->assertRedirect();

        $this->assertDatabaseHas('sports_data_imports', [
            'status' => SportsDataImport::STATUS_IMPORTED,
            'dry_run' => false,
            'teams_count' => 1,
            'matches_count' => 0,
        ]);
        $this->assertDatabaseHas('players', [
            'name' => 'Teboho Mokoena',
            'position' => 'Meio-campista',
        ]);
    }

    private function createCompetition(): Competition
    {
        return Competition::query()->create([
            'name' => 'Copa do Mundo 2026 - Snapshot FIFA',
            'slug' => 'copa-do-mundo-2026-fifa-snapshot',
            'sport' => 'football',
            'season' => '2026',
        ]);
    }

    private function uploadedWorldCupJson(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'world-cup-2026-demo.json',
            file_get_contents(database_path('data/world-cup-2026-demo.json')),
        );
    }

    private function uploadedTeamJson(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'team-brasil-demo.json',
            file_get_contents(database_path('data/team-brasil-demo.json')),
        );
    }

    private function uploadedTeamStatisticsJson(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'team-africa-do-sul-statistics.json',
            file_get_contents(database_path('data/team-africa-do-sul-statistics.json')),
        );
    }
}
