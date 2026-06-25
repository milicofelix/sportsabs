<?php

namespace App\Support;

use App\Models\SportsDataImport;
use App\Models\Team;

class TeamStatisticsImportRunResult
{
    public function __construct(
        public readonly SportsDataImport $importRun,
        public readonly SportsDataImportValidation $validation,
        public readonly ?Team $team = null,
        public readonly int $playersImported = 0,
    ) {
    }
}
