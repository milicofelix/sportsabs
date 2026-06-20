<?php

namespace App\Support;

class SportsDataImportValidation
{
    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(
        private readonly array $errors,
        private readonly int $teamsCount = 0,
        private readonly int $matchesCount = 0,
    ) {
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array<int, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function teamsCount(): int
    {
        return $this->teamsCount;
    }

    public function matchesCount(): int
    {
        return $this->matchesCount;
    }
}
