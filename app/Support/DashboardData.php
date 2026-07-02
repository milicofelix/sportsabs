<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;

class DashboardData
{
    public function __construct(
        private readonly CompetitionStats $stats,
        private readonly StandingsPayload $standingsPayload,
    ) {}

    public function forCompetition(Competition $competition): array
    {
        $competition->loadCount(['teams', 'matches']);

        return [
            'competition' => $this->competitionPayload($competition),
            'competitions' => $this->competitionsPayload(),
            'standings' => $this->standingsPayload->forCompetition($competition),
            'upcomingMatches' => $this->matchesPayload(
                $competition->matches()
                    ->where('status', 'scheduled')
                    ->with(['homeTeam', 'awayTeam'])
                    ->orderBy('starts_at')
                    ->limit(4)
                    ->get()
            ),
            'recentMatches' => $this->matchesPayload(
                $competition->matches()
                    ->where('status', 'finished')
                    ->with(['homeTeam', 'awayTeam'])
                    ->latest('starts_at')
                    ->limit(4)
                    ->get()
            ),
            'topScorers' => $this->stats->topScorers($competition),
            'topAssists' => $this->stats->topAssists($competition),
            'cards' => $this->stats->cards($competition),
        ];
    }

    private function competitionPayload(Competition $competition): array
    {
        return [
            'name' => $competition->name,
            'slug' => $competition->slug,
            'season' => $competition->season,
            'country' => $competition->country,
            'teams_count' => $competition->teams_count,
            'matches_count' => $competition->matches_count,
        ];
    }

    private function competitionsPayload(): array
    {
        return Competition::query()
            ->withCount(['teams', 'matches'])
            ->orderBy('name')
            ->get()
            ->map(fn (Competition $competition) => $this->competitionPayload($competition))
            ->all();
    }

    private function matchesPayload($matches): array
    {
        return $matches->map(fn (GameMatch $match) => [
            'slug' => $match->slug,
            'status' => $match->status,
            'starts_at' => DateTimePayload::local($match->starts_at),
            'venue' => $match->venue,
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'home_team' => $this->teamPayload($match->homeTeam),
            'away_team' => $this->teamPayload($match->awayTeam),
        ])->all();
    }

    private function teamPayload($team): array
    {
        return [
            'name' => $team->name,
            'slug' => $team->slug,
            'short_name' => $team->short_name,
            'flag' => $team->flag,
            'crest_url' => $team->crest_url,
            'group_name' => $team->group_name,
        ];
    }
}
