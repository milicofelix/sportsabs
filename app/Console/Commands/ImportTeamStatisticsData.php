<?php

namespace App\Console\Commands;

use App\Services\TeamStatisticsImportRunner;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportTeamStatisticsData extends Command
{
    protected $signature = 'sports:import-team-statistics-json
        {path=database/data/team-africa-do-sul-statistics.json : Caminho absoluto ou relativo ao projeto}
        {--dry-run : Valida o JSON sem gravar no banco}';

    protected $description = 'Valida e importa estatisticas de jogadores de um time a partir de um JSON.';

    public function handle(TeamStatisticsImportRunner $runner): int
    {
        $path = $this->resolvePath((string) $this->argument('path'));
        $dryRun = (bool) $this->option('dry-run');

        try {
            $result = $runner->run($path, $dryRun);

            if ($dryRun) {
                $this->info('JSON de estatisticas do time valido para importacao.');
                $this->line("Times: {$result->validation->teamsCount()}");

                return self::SUCCESS;
            }
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Estatisticas importadas: {$result->team?->name}");
        $this->line("Jogadores: {$result->playersImported}");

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
