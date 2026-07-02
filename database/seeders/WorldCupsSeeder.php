<?php

namespace Database\Seeders;

use App\Services\SportsDataImporter;
use App\Services\TeamDataImporter;
use App\Services\TeamRostersDataImporter;
use App\Services\TeamStatisticsImporter;
use Illuminate\Database\Seeder;

class WorldCupsSeeder extends Seeder
{
    public function run(
        SportsDataImporter $sportsDataImporter,
        TeamRostersDataImporter $teamRostersDataImporter,
        TeamDataImporter $teamDataImporter,
        TeamStatisticsImporter $teamStatisticsImporter,
    ): void {
        foreach ($this->competitionFiles() as $file) {
            $sportsDataImporter->import(database_path($file));
        }

        foreach ($this->teamFiles() as $file) {
            $teamDataImporter->import(database_path($file));
        }

        foreach ($this->rosterFiles() as $file) {
            $teamRostersDataImporter->import(database_path($file));
        }

        foreach ($this->statisticsFiles() as $file) {
            $teamStatisticsImporter->import(database_path($file));
        }
    }

    /**
     * @return array<int, string>
     */
    private function competitionFiles(): array
    {
        return [
            'data/world-cup-2026-fifa-snapshot.json',
            'data/world-cup-2022.json',
            'data/world-cup-2018.json',
            'data/world-cup-2014.json',
            'data/world-cup-2010.json',
            'data/world-cup-2006.json',
            'data/world-cup-2002.json',
            'data/world-cup-1998.json',
            'data/world-cup-1994.json',
            'data/world-cup-1990.json',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function teamFiles(): array
    {
        return [
            'data/team-brasil-elenco.json',
            'data/team-canada-elenco.json',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function rosterFiles(): array
    {
        return [
            'data/team-rosters-world-cup-2026-remaining.json',
            'data/team-rosters-world-cup-2022.json',
            'data/team-rosters-world-cup-2018.json',
            'data/team-rosters-world-cup-2014.json',
            'data/team-rosters-world-cup-2010.json',
            'data/team-rosters-world-cup-2006.json',
            'data/team-rosters-world-cup-2002.json',
            'data/team-rosters-world-cup-1998.json',
            'data/team-rosters-world-cup-1994.json',
            'data/team-rosters-world-cup-1990.json',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function statisticsFiles(): array
    {
        return [
            'data/team-africa-do-sul-statistics.json',
            'data/team-alemanha-statistics.json',
            'data/team-argentina-statistics.json',
        ];
    }
}
