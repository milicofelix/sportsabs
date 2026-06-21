<?php

namespace App\Console\Commands;

use App\Services\MatchDataImportRunner;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportMatchData extends Command
{
    protected $signature = 'sports:import-match-json
        {path=database/data/match-escocia-brasil-result.json : Caminho absoluto ou relativo ao projeto}
        {--dry-run : Valida o JSON sem gravar no banco}';

    protected $description = 'Valida e importa jogos/resultados a partir de um JSON modular.';

    public function handle(MatchDataImportRunner $runner): int
    {
        $path = $this->resolvePath((string) $this->argument('path'));
        $dryRun = (bool) $this->option('dry-run');

        try {
            $result = $runner->run($path, $dryRun);

            if ($dryRun) {
                $this->info('JSON de jogos valido para importacao.');
                $this->line("Jogos: {$result->validation->matchesCount()}");

                return self::SUCCESS;
            }
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Jogos importados: {$result->matchesImported}");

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
