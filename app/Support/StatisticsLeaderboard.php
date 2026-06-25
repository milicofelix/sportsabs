<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Support\Collection;

class StatisticsLeaderboard
{
    public function topScorers(?Competition $competition = null, int $limit = 20): array
    {
        $eventRows = $this->goalEvents($competition)
            ->groupBy(fn ($event) => $event->player_name.'|'.$event->team?->slug)
            ->map(fn ($events) => [
                'player_name' => $events->first()->player_name,
                'team' => $this->teamPayload($events->first()->team),
                'competition' => $this->competitionPayload($events->first()->match->competition),
                'goals' => $events->count(),
            ]);

        return $this->mergeStatRows(
            $eventRows,
            $this->playerStatisticRows($competition, 'goals'),
            'goals',
        )
            ->sortByDesc('goals')
            ->values()
            ->take($limit)
            ->all();
    }

    public function topAssists(?Competition $competition = null, int $limit = 20): array
    {
        $eventRows = $this->goalEvents($competition)
            ->filter(fn ($event) => filled($event->metadata['assist'] ?? null))
            ->groupBy(fn ($event) => ($event->metadata['assist'] ?? '').'|'.$event->team?->slug)
            ->map(fn ($events) => [
                'player_name' => $events->first()->metadata['assist'],
                'team' => $this->teamPayload($events->first()->team),
                'competition' => $this->competitionPayload($events->first()->match->competition),
                'assists' => $events->count(),
            ]);

        return $this->mergeStatRows(
            $eventRows,
            $this->playerStatisticRows($competition, 'assists'),
            'assists',
        )
            ->sortByDesc('assists')
            ->values()
            ->take($limit)
            ->all();
    }

    public function cards(?Competition $competition = null, int $limit = 20): array
    {
        return $this->finishedMatches($competition)
            ->get()
            ->flatMap(fn (GameMatch $match) => $match->events->whereIn('type', ['yellow_card', 'red_card']))
            ->groupBy(fn ($event) => $event->player_name.'|'.$event->team?->slug)
            ->map(fn ($events) => [
                'player_name' => $events->first()->player_name,
                'team' => $this->teamPayload($events->first()->team),
                'competition' => $this->competitionPayload($events->first()->match->competition),
                'yellow_cards' => $events->where('type', 'yellow_card')->count(),
                'red_cards' => $events->where('type', 'red_card')->count(),
                'total' => $events->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->take($limit)
            ->all();
    }

    private function goalEvents(?Competition $competition)
    {
        return $this->finishedMatches($competition)
            ->get()
            ->flatMap(fn (GameMatch $match) => $match->events->where('type', 'goal'));
    }

    private function finishedMatches(?Competition $competition)
    {
        return GameMatch::query()
            ->where('status', 'finished')
            ->when($competition, fn ($query) => $query->where('competition_id', $competition->id))
            ->with(['competition', 'events.team']);
    }

    private function playerStatisticRows(?Competition $competition, string $field): Collection
    {
        return Player::query()
            ->whereNotNull('metadata->statistics->'.$field)
            ->where('metadata->statistics->'.$field, '>', 0)
            ->whereHas('team', fn ($query) => $query->when($competition, fn ($query) => $query->where('competition_id', $competition->id)))
            ->with('team.competition')
            ->get()
            ->mapWithKeys(fn (Player $player) => [
                $player->name.'|'.$player->team?->slug => [
                    'player_name' => $player->name,
                    'team' => $this->teamPayload($player->team),
                    'competition' => $this->competitionPayload($player->team?->competition),
                    $field => (int) ($player->metadata['statistics'][$field] ?? 0),
                ],
            ]);
    }

    private function mergeStatRows(Collection $eventRows, Collection $playerRows, string $field): Collection
    {
        $rows = $eventRows;

        $playerRows->each(function (array $playerRow, string $key) use ($field, &$rows) {
            $existing = $rows->get($key);

            if (! $existing) {
                $rows->put($key, $playerRow);

                return;
            }

            $rows->put($key, [
                ...$existing,
                $field => max((int) ($existing[$field] ?? 0), (int) ($playerRow[$field] ?? 0)),
            ]);
        });

        return $rows;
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

    private function competitionPayload(?Competition $competition): ?array
    {
        if (! $competition) {
            return null;
        }

        return [
            'name' => $competition->name,
            'slug' => $competition->slug,
        ];
    }
}
