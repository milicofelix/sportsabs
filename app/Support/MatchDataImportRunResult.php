<?php

namespace App\Support;

use App\Models\SportsDataImport;

class MatchDataImportRunResult
{
    public function __construct(
        public readonly SportsDataImport $importRun,
        public readonly SportsDataImportValidation $validation,
        public readonly int $matchesImported = 0,
    ) {
    }
}
