<?php

namespace App\Console\Commands;

use App\Services\GroupStageMatchResetter;
use App\Services\MatchDataImportRunner;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportMatchData extends Command
{
    protected $signature = 'sports:import-match-json
        {path=database/data/match-escocia-brasil-result.json : Caminho absoluto ou relativo ao projeto}
        {--dry-run : Valida o JSON sem gravar no banco}
        {--replace-group-stage : Apaga os jogos da fase de grupos e remove a classificacao manual antes de importar}';

    protected $description = 'Valida e importa jogos/resultados a partir de um JSON modular.';

    public function handle(MatchDataImportRunner $runner, GroupStageMatchResetter $groupStageResetter): int
    {
        $path = $this->resolvePath((string) $this->argument('path'));
        $dryRun = (bool) $this->option('dry-run');
        $replaceGroupStage = (bool) $this->option('replace-group-stage');

        try {
            $deletedMatches = 0;
            $result = $runner->run(
                $path,
                $dryRun,
                $replaceGroupStage && ! $dryRun
                    ? function () use ($groupStageResetter, $path, &$deletedMatches): void {
                        $deletedMatches = $groupStageResetter->reset($path);
                    }
                    : null,
            );

            if ($dryRun) {
                $this->info('JSON de jogos valido para importacao.');
                $this->line("Jogos: {$result->validation->matchesCount()}");

                return self::SUCCESS;
            }

            if ($replaceGroupStage) {
                $this->line("Jogos de grupo substituidos: {$deletedMatches}");
                $this->line('Classificacao manual removida para recalculo pelos placares.');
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
