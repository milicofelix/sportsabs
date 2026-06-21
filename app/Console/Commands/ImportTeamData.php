<?php

namespace App\Console\Commands;

use App\Services\TeamDataImportRunner;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportTeamData extends Command
{
    protected $signature = 'sports:import-team-json
        {path=database/data/team-brasil-demo.json : Caminho absoluto ou relativo ao projeto}
        {--dry-run : Valida o JSON sem gravar no banco}';

    protected $description = 'Valida e importa dados de um unico time a partir de um JSON.';

    public function handle(TeamDataImportRunner $runner): int
    {
        $path = $this->resolvePath((string) $this->argument('path'));
        $dryRun = (bool) $this->option('dry-run');

        try {
            $result = $runner->run($path, $dryRun);

            if ($dryRun) {
                $this->info('JSON de time valido para importacao.');
                $this->line("Times: {$result->validation->teamsCount()}");

                return self::SUCCESS;
            }
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Time importado: {$result->team?->name}");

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
