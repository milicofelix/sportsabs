<?php

namespace App\Support;

use App\Models\GameMatch;
use App\Models\Team;

class MatchPayload
{
    public function forMatch(GameMatch $match): array
    {
        return [
            'slug' => $match->slug,
            'status' => $match->status,
            'starts_at' => DateTimePayload::local($match->starts_at),
            'venue' => $match->venue,
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'competition' => [
                'name' => $match->competition->name,
                'slug' => $match->competition->slug,
                'can_edit_scores' => $match->competition->allowsScoreEditing(),
            ],
            'home_team' => $this->team($match->homeTeam),
            'away_team' => $this->team($match->awayTeam),
        ];
    }

    public function team(Team $team): array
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
