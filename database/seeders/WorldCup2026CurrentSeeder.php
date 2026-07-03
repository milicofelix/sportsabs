<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Services\MatchDataImporter;
use App\Services\SportsDataImporter;
use App\Services\TeamStatisticsImporter;
use Illuminate\Database\Seeder;

class WorldCup2026CurrentSeeder extends Seeder
{
    public function run(
        SportsDataImporter $sportsDataImporter,
        MatchDataImporter $matchDataImporter,
        TeamStatisticsImporter $teamStatisticsImporter,
    ): void {
        $sportsDataImporter->import(database_path('data/world-cup-2026-current.json'));
        $this->clearManualStandings();
        $matchDataImporter->import(database_path('data/match-world-cup-2026-played-current.json'));

        foreach ($this->statisticsFiles() as $file) {
            $teamStatisticsImporter->import($file);
        }
    }

    private function clearManualStandings(): void
    {
        $competition = Competition::query()
            ->where('slug', 'copa-do-mundo-2026-fifa-snapshot')
            ->firstOrFail();

        $competition->teams()
            ->get()
            ->each(function ($team): void {
                $metadata = $team->metadata ?? [];
                unset($metadata['standing']);

                $team->update(['metadata' => $metadata]);
            });
    }

    /**
     * @return array<int, string>
     */
    private function statisticsFiles(): array
    {
        return glob(database_path('data/team-statistics/world-cup-2026/*.json')) ?: [];
    }
}
