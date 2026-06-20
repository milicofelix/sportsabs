<?php

namespace Tests\Feature;

use App\Models\SportsDataImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            );
    }
}
