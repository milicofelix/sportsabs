<?php

namespace App\Services;

use App\Models\SportsDataImport;
use App\Support\TeamStatisticsImportRunResult;
use InvalidArgumentException;

class TeamStatisticsImportRunner
{
    public function __construct(
        private readonly TeamStatisticsImporter $importer,
    ) {
    }

    public function run(string $path, bool $dryRun = false): TeamStatisticsImportRunResult
    {
        $importRun = SportsDataImport::query()->create([
            'source_path' => $path,
            'source_hash' => $this->sourceHash($path),
            'status' => SportsDataImport::STATUS_RUNNING,
            'dry_run' => $dryRun,
            'started_at' => now(),
        ]);

        try {
            $validation = $this->importer->validate($path);

            if ($dryRun) {
                $importRun->update([
                    'status' => SportsDataImport::STATUS_VALIDATED,
                    'teams_count' => 1,
                    'matches_count' => 0,
                    'finished_at' => now(),
                ]);

                return new TeamStatisticsImportRunResult($importRun->refresh(), $validation);
            }

            $result = $this->importer->import($path);

            $importRun->update([
                'competition_id' => $result['team']->competition_id,
                'status' => SportsDataImport::STATUS_IMPORTED,
                'teams_count' => 1,
                'matches_count' => 0,
                'finished_at' => now(),
            ]);

            return new TeamStatisticsImportRunResult(
                $importRun->refresh(),
                $validation,
                $result['team'],
                $result['playersImported'],
            );
        } catch (InvalidArgumentException $exception) {
            $importRun->update([
                'status' => SportsDataImport::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
                'errors' => $this->extractErrors($exception->getMessage()),
                'finished_at' => now(),
            ]);

            throw $exception;
        }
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
