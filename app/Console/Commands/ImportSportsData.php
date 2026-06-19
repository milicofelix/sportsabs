<?php

namespace App\Console\Commands;

use App\Services\SportsDataImporter;
use Illuminate\Console\Command;

class ImportSportsData extends Command
{
    protected $signature = 'sports:import-json {path=database/data/world-cup-2026-demo.json}';

    protected $description = 'Importa competicoes, times, elencos e jogos a partir de um JSON.';

    public function handle(SportsDataImporter $importer): int
    {
        $competition = $importer->import(base_path($this->argument('path')));

        $this->info("Importacao concluida: {$competition->name}");

        return self::SUCCESS;
    }
}
