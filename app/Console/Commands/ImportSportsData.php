<?php

namespace App\Console\Commands;

use App\Models\SportsDataImport;
use App\Services\SportsDataImporter;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportSportsData extends Command
{
    protected $signature = 'sports:import-json
        {path=database/data/world-cup-2026-demo.json : Caminho absoluto ou relativo ao projeto}
        {--dry-run : Valida o JSON sem gravar no banco}';

    protected $description = 'Valida e importa competicoes, times, elencos e jogos a partir de um JSON.';

    public function handle(SportsDataImporter $importer): int
    {
        $path = $this->resolvePath((string) $this->argument('path'));
        $dryRun = (bool) $this->option('dry-run');
        $importRun = SportsDataImport::query()->create([
            'source_path' => $path,
            'source_hash' => $this->sourceHash($path),
            'status' => SportsDataImport::STATUS_RUNNING,
            'dry_run' => $dryRun,
            'started_at' => now(),
        ]);

        try {
            if ($dryRun) {
                $validation = $importer->validate($path);

                $importRun->update([
                    'status' => SportsDataImport::STATUS_VALIDATED,
                    'teams_count' => $validation->teamsCount(),
                    'matches_count' => $validation->matchesCount(),
                    'finished_at' => now(),
                ]);

                $this->info('JSON valido para importacao.');
                $this->line("Times: {$validation->teamsCount()}");
                $this->line("Jogos: {$validation->matchesCount()}");

                return self::SUCCESS;
            }

            $validation = $importer->validate($path);
            $competition = $importer->import($path);

            $importRun->update([
                'competition_id' => $competition->id,
                'status' => SportsDataImport::STATUS_IMPORTED,
                'teams_count' => $validation->teamsCount(),
                'matches_count' => $validation->matchesCount(),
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

        $this->info("Importacao concluida: {$competition->name}");

        return self::SUCCESS;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, DIRECTORY_SEPARATOR)) {
            return $path;
        }

        return base_path($path);
    }

    private function sourceHash(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        return hash_file('sha256', $path) ?: null;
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
