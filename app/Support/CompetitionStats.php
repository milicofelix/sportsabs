<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;

class CompetitionStats
{
    public function topScorers(Competition $competition, int $limit = 5): array
    {
        return $this->goalEvents($competition)
            ->groupBy(fn ($event) => $event->player_name.'|'.$event->team?->slug)
            ->map(fn ($events) => [
                'player_name' => $events->first()->player_name,
                'team' => $this->teamPayload($events->first()->team),
                'goals' => $events->count(),
            ])
            ->sortByDesc('goals')
            ->values()
            ->take($limit)
            ->all();
    }

    public function topAssists(Competition $competition, int $limit = 5): array
    {
        return $this->goalEvents($competition)
            ->filter(fn ($event) => filled($event->metadata['assist'] ?? null))
            ->groupBy(fn ($event) => ($event->metadata['assist'] ?? '').'|'.$event->team?->slug)
            ->map(fn ($events) => [
                'player_name' => $events->first()->metadata['assist'],
                'team' => $this->teamPayload($events->first()->team),
                'assists' => $events->count(),
            ])
            ->sortByDesc('assists')
            ->values()
            ->take($limit)
            ->all();
    }

    public function cards(Competition $competition, int $limit = 5): array
    {
        return $competition->matches()
            ->where('status', 'finished')
            ->with(['events.team'])
            ->get()
            ->flatMap(fn (GameMatch $match) => $match->events->whereIn('type', ['yellow_card', 'red_card']))
            ->groupBy(fn ($event) => $event->player_name.'|'.$event->team?->slug)
            ->map(fn ($events) => [
                'player_name' => $events->first()->player_name,
                'team' => $this->teamPayload($events->first()->team),
                'yellow_cards' => $events->where('type', 'yellow_card')->count(),
                'red_cards' => $events->where('type', 'red_card')->count(),
                'total' => $events->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->take($limit)
            ->all();
    }

    private function goalEvents(Competition $competition)
    {
        return $competition->matches()
            ->where('status', 'finished')
            ->with(['events.team'])
            ->get()
            ->flatMap(fn (GameMatch $match) => $match->events->where('type', 'goal'));
    }

    private function teamPayload(?Team $team): ?array
    {
        if (! $team) {
            return null;
        }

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
