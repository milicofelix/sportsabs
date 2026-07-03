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
            'home_players' => $this->players($match->homeTeam),
            'away_players' => $this->players($match->awayTeam),
            'event_stats' => $this->eventStats($match),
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

    public function players(Team $team): array
    {
        return $team->players()
            ->where(fn ($query) => $query->whereNull('position')->orWhere('position', '!=', 'Treinador'))
            ->orderByRaw("case position when 'Goleiro' then 1 when 'Goleiros' then 1 when 'Defensor' then 2 when 'Defensores' then 2 when 'Meio-campista' then 3 when 'Meias' then 3 when 'Atacante' then 4 when 'Atacantes' then 4 else 5 end")
            ->orderBy('shirt_number')
            ->orderBy('name')
            ->get()
            ->map(fn ($player) => [
                'id' => $player->id,
                'name' => $player->name,
                'position' => $player->position,
                'shirt_number' => $player->shirt_number,
            ])
            ->all();
    }

    private function eventStats(GameMatch $match): array
    {
        $players = $match->homeTeam->players
            ->merge($match->awayTeam->players)
            ->keyBy('id');
        $stats = [];

        foreach ($match->events()->where('type', 'goal')->get() as $event) {
            $playerId = $event->player_id;

            if ($playerId) {
                $stats[$playerId] ??= ['goals' => 0, 'assists' => 0];
                $stats[$playerId]['goals']++;
            }

            $assistPlayerId = $event->metadata['assist_player_id'] ?? null;

            if (! $assistPlayerId && isset($event->metadata['assist'])) {
                $assistPlayerId = $players
                    ->first(fn ($player) => mb_strtolower($player->name) === mb_strtolower($event->metadata['assist']))
                    ?->id;
            }

            if ($assistPlayerId) {
                $stats[$assistPlayerId] ??= ['goals' => 0, 'assists' => 0];
                $stats[$assistPlayerId]['assists']++;
            }
        }

        return $stats;
    }
}
