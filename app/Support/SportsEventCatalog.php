<?php

namespace App\Support;

use App\Models\Competition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SportsEventCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function events(?string $active = null): array
    {
        return collect($this->definitions())
            ->map(function (array $event) use ($active): array {
                $count = (clone $this->queryForEvent($event['slug']))->count();

                return [
                    ...$event,
                    'competitions_count' => $count,
                    'active' => $active === $event['slug'],
                ];
            })
            ->values()
            ->all();
    }

    public function defaultEventSlug(): string
    {
        return 'copa-do-mundo';
    }

    public function eventSlugForCompetition(?Competition $competition): string
    {
        if (! $competition) {
            return $this->defaultEventSlug();
        }

        $metadataEvent = $competition->metadata['event_slug'] ?? null;

        if (is_string($metadataEvent) && $metadataEvent !== '') {
            return $metadataEvent;
        }

        $key = str($competition->slug.' '.$competition->name)->lower()->ascii()->toString();

        return match (true) {
            str_contains($key, 'copa-do-mundo'), str_contains($key, 'world-cup') => 'copa-do-mundo',
            str_contains($key, 'brasileirao'), str_contains($key, 'serie-a') => 'brasileirao-serie-a',
            str_contains($key, 'paulista') => 'campeonato-paulista',
            str_contains($key, 'copa-do-brasil') => 'copa-do-brasil',
            str_contains($key, 'formula-1'), str_contains($key, 'f1') => 'formula-1',
            default => 'outros',
        };
    }

    public function activeEventSlug(?string $requestedEvent, ?Competition $competition = null): string
    {
        if ($requestedEvent && $this->hasEvent($requestedEvent)) {
            return $requestedEvent;
        }

        return $this->eventSlugForCompetition($competition);
    }

    public function competitionFor(?string $eventSlug, ?string $competitionSlug = null): ?Competition
    {
        if ($competitionSlug) {
            return Competition::query()->where('slug', $competitionSlug)->firstOrFail();
        }

        return $this->queryForEvent($eventSlug ?: $this->defaultEventSlug())
            ->orderByRaw('cast(season as unsigned) desc')
            ->orderByDesc('starts_on')
            ->orderBy('name')
            ->first();
    }

    public function queryForEvent(string $eventSlug): Builder
    {
        $query = Competition::query();

        return match ($eventSlug) {
            'copa-do-mundo' => $query->where(fn (Builder $query) => $query
                ->where('slug', 'like', 'copa-do-mundo%')
                ->orWhere('name', 'like', '%Copa do Mundo%')
                ->orWhere('metadata->event_slug', 'copa-do-mundo')),
            'brasileirao-serie-a' => $query->where(fn (Builder $query) => $query
                ->where('slug', 'like', '%brasileirao%')
                ->orWhere('name', 'like', '%Brasileir%')
                ->orWhere('metadata->event_slug', 'brasileirao-serie-a')),
            'campeonato-paulista' => $query->where(fn (Builder $query) => $query
                ->where('slug', 'like', '%paulista%')
                ->orWhere('name', 'like', '%Paulista%')
                ->orWhere('metadata->event_slug', 'campeonato-paulista')),
            'copa-do-brasil' => $query->where(fn (Builder $query) => $query
                ->where('slug', 'like', '%copa-do-brasil%')
                ->orWhere('name', 'like', '%Copa do Brasil%')
                ->orWhere('metadata->event_slug', 'copa-do-brasil')),
            'formula-1' => $query->where(fn (Builder $query) => $query
                ->where('slug', 'like', '%formula-1%')
                ->orWhere('slug', 'like', '%f1%')
                ->orWhere('name', 'like', '%Fórmula 1%')
                ->orWhere('name', 'like', '%Formula 1%')
                ->orWhere('metadata->event_slug', 'formula-1')),
            'outros' => $query->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query
                    ->where('slug', 'not like', 'copa-do-mundo%')
                    ->where('slug', 'not like', '%brasileirao%')
                    ->where('slug', 'not like', '%paulista%')
                    ->where('slug', 'not like', '%copa-do-brasil%')
                    ->where('slug', 'not like', '%formula-1%')
                    ->where('slug', 'not like', '%f1%'))),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function competitionsForEvent(string $eventSlug): Collection
    {
        return $this->queryForEvent($eventSlug)
            ->withCount(['teams', 'matches'])
            ->orderByRaw('cast(season as unsigned) desc')
            ->orderByDesc('starts_on')
            ->orderBy('name')
            ->get();
    }

    private function hasEvent(string $slug): bool
    {
        return collect($this->definitions())->contains(fn (array $event): bool => $event['slug'] === $slug);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function definitions(): array
    {
        return [
            ['slug' => 'copa-do-mundo', 'name' => 'Copa do Mundo', 'sport' => 'Futebol'],
            ['slug' => 'brasileirao-serie-a', 'name' => 'Brasileirão Série A', 'sport' => 'Futebol'],
            ['slug' => 'campeonato-paulista', 'name' => 'Campeonato Paulista', 'sport' => 'Futebol'],
            ['slug' => 'copa-do-brasil', 'name' => 'Copa do Brasil', 'sport' => 'Futebol'],
            ['slug' => 'formula-1', 'name' => 'Fórmula 1', 'sport' => 'Automobilismo'],
            ['slug' => 'outros', 'name' => 'Outros esportes', 'sport' => 'Multi-esporte'],
        ];
    }
}
