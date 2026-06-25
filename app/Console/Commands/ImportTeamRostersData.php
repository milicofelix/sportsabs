<?php

namespace App\Console\Commands;

use App\Models\SportsDataImport;
use App\Services\TeamRostersDataImporter;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportTeamRostersData extends Command
{
    protected $signature = 'sports:import-team-rosters-json
        {path=database/data/team-rosters-world-cup-2026-remaining.json : Caminho absoluto ou relativo ao projeto}
        {--dry-run : Valida o JSON sem gravar no banco}';

    protected $description = 'Valida e importa elencos de varias selecoes a partir de um unico JSON.';

    public function handle(TeamRostersDataImporter $importer): int
    {
        $path = $this->resolvePath((string) $this->argument('path'));
        $dryRun = (bool) $this->option('dry-run');
        $importRun = SportsDataImport::query()->create([
            'source_path' => $path,
            'source_hash' => is_file($path) ? hash_file('sha256', $path) : null,
            'status' => SportsDataImport::STATUS_RUNNING,
            'dry_run' => $dryRun,
            'started_at' => now(),
        ]);

        try {
            $summary = $importer->validate($path);

            if ($dryRun) {
                $importRun->update([
                    'status' => SportsDataImport::STATUS_VALIDATED,
                    'teams_count' => $summary['teams'],
                    'matches_count' => 0,
                    'finished_at' => now(),
                ]);
                $this->info('JSON de elencos valido para importacao.');
                $this->line("Times: {$summary['teams']}");
                $this->line("Jogadores: {$summary['players']}");

                return self::SUCCESS;
            }

            $result = $importer->import($path);
            $importRun->update([
                'competition_id' => $result['competition']->id,
                'status' => SportsDataImport::STATUS_IMPORTED,
                'teams_count' => $result['teams'],
                'matches_count' => 0,
                'finished_at' => now(),
            ]);
        } catch (InvalidArgumentException $exception) {
            $importRun->update([
                'status' => SportsDataImport::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
                'errors' => $this->extractErrors($exception->getMessage()),
                'finished_at' => now(),
            ]);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Elencos importados: {$result['competition']->name}");
        $this->line("Times: {$result['teams']}");
        $this->line("Jogadores: {$result['players']}");

        return self::SUCCESS;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, DIRECTORY_SEPARATOR)) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * @return array<int, string>
     */
    private function extractErrors(string $message): array
    {
        $lines = array_filter(array_map('trim', explode(PHP_EOL, $message)));
        $errors = [];

        foreach ($lines as $line) {
            if (str_starts_with($line, '- ')) {
                $errors[] = substr($line, 2);
            }
        }

        return $errors === [] ? [$message] : $errors;
    }
}
