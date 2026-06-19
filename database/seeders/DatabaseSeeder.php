<?php

namespace Database\Seeders;

use App\Services\SportsDataImporter;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(SportsDataImporter $importer): void
    {
        $importer->import(database_path('data/world-cup-2026-demo.json'));
        $importer->import(database_path('data/brasileirao-serie-a-demo.json'));
    }
}
