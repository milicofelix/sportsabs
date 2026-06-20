<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\SportsDataImport;

class SportsDataImportRunResult
{
    public function __construct(
        public readonly SportsDataImport $importRun,
        public readonly SportsDataImportValidation $validation,
        public readonly ?Competition $competition = null,
    ) {
    }
}
