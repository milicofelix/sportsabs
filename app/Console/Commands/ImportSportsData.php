<?php

namespace App\Console\Commands;

use App\Services\SportsDataImportRunner;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportSportsData extends Command
{
    protected $signature = 'sports:import-json
        {path=database/data/world-cup-2026-demo.json : Caminho absoluto ou relativo ao projeto}
        {--dry-run : Valida o JSON sem gravar no banco}';

    protected $description = 'Valida e importa competicoes, times, elencos e jogos a partir de um JSON.';

    public function handle(SportsDataImportRunner $runner): int
    {
        $path = $this->resolvePath((string) $this->argument('path'));
        $dryRun = (bool) $this->option('dry-run');

        try {
            $result = $runner->run($path, $dryRun);

            if ($dryRun) {
                $this->info('JSON valido para importacao.');
                $this->line("Times: {$result->validation->teamsCount()}");
                $this->line("Jogos: {$result->validation->matchesCount()}");

                return self::SUCCESS;
            }
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Importacao concluida: {$result->competition?->name}");

        return self::SUCCESS;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, DIRECTORY_SEPARATOR)) {
            return $path;
        }

        return base_path($path);
    }
}
