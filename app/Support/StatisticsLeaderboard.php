<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Support\Collection;

class StatisticsLeaderboard
{
    public function topScorers(?Competition $competition = null, int $limit = 20, ?array $competitionIds = null): array
    {
        $eventRows = $this->goalEvents($competition, $competitionIds)
            ->groupBy(fn ($event) => $event->player_name.'|'.$event->team?->slug)
            ->map(fn ($events) => [
                'player_name' => $events->first()->player_name,
                'team' => $this->teamPayload($events->first()->team),
                'competition' => $this->competitionPayload($events->first()->match->competition),
                'goals' => $events->count(),
            ]);

        return $this->mergeStatRows(
            $eventRows,
            $this->playerStatisticRows($competition, 'goals', $competitionIds),
            'goals',
        )
            ->sortByDesc('goals')
            ->values()
            ->take($limit)
            ->all();
    }

    public function topAssists(?Competition $competition = null, int $limit = 20, ?array $competitionIds = null): array
    {
        $eventRows = $this->goalEvents($competition, $competitionIds)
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
            $this->playerStatisticRows($competition, 'assists', $competitionIds),
            'assists',
        )
            ->sortByDesc('assists')
            ->values()
            ->take($limit)
            ->all();
    }

    public function cards(?Competition $competition = null, int $limit = 20, ?array $competitionIds = null): array
    {
        return $this->finishedMatches($competition, $competitionIds)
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

    private function goalEvents(?Competition $competition, ?array $competitionIds = null)
    {
        return $this->finishedMatches($competition, $competitionIds)
            ->get()
            ->flatMap(fn (GameMatch $match) => $match->events->where('type', 'goal'));
    }

    private function finishedMatches(?Competition $competition, ?array $competitionIds = null)
    {
        return GameMatch::query()
            ->where('status', 'finished')
            ->when($competition, fn ($query) => $query->where('competition_id', $competition->id))
            ->when(! $competition && $competitionIds !== null, fn ($query) => $query->whereIn('competition_id', $competitionIds))
            ->with(['competition', 'events.team']);
    }

    private function playerStatisticRows(?Competition $competition, string $field, ?array $competitionIds = null): Collection
    {
        return Player::query()
            ->whereNotNull('metadata->statistics->'.$field)
            ->where('metadata->statistics->'.$field, '>', 0)
            ->whereHas('team', fn ($query) => $query
                ->when($competition, fn ($query) => $query->where('competition_id', $competition->id))
                ->when(! $competition && $competitionIds !== null, fn ($query) => $query->whereIn('competition_id', $competitionIds)))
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
