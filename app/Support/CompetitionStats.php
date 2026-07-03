<?php

namespace App\Support;

use App\Models\Competition;

class CompetitionStats
{
    public function __construct(private readonly StatisticsLeaderboard $leaderboard) {}

    public function topScorers(Competition $competition, int $limit = 5): array
    {
        return $this->leaderboard->topScorers($competition, $limit);
    }

    public function topAssists(Competition $competition, int $limit = 5): array
    {
        return $this->leaderboard->topAssists($competition, $limit);
    }

    public function cards(Competition $competition, int $limit = 5): array
    {
        return $this->leaderboard->cards($competition, $limit);
    }
}
