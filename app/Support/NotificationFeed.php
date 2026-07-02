<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;
use Illuminate\Http\Request;

class NotificationFeed
{
    public function __construct(private readonly MatchPayload $matchPayload)
    {
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, competition: array<string, string|null>|null}
     */
    public function forRequest(Request $request): array
    {
        $competition = $this->competitionForRequest($request);

        if (! $competition) {
            return [
                'competition' => null,
                'items' => [],
            ];
        }

        $upcoming = $competition->matches()
            ->where('status', 'scheduled')
            ->with(['competition', 'homeTeam', 'awayTeam'])
            ->orderBy('starts_at')
            ->limit(5)
            ->get()
            ->map(fn (GameMatch $match) => $this->item('upcoming', $match));

        $recentResults = $competition->matches()
            ->where('status', 'finished')
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->with(['competition', 'homeTeam', 'awayTeam'])
            ->orderByDesc('starts_at')
            ->limit(4)
            ->get()
            ->map(fn (GameMatch $match) => $this->item('result', $match));

        return [
            'competition' => [
                'name' => $competition->name,
                'slug' => $competition->slug,
            ],
            'items' => $upcoming
                ->concat($recentResults)
                ->sortByDesc(fn (array $item): int => $item['type'] === 'upcoming' ? 1 : 0)
                ->values()
                ->all(),
        ];
    }

    private function competitionForRequest(Request $request): ?Competition
    {
        $slug = $request->query('competition');

        if (! $slug && preg_match('/^\/competicoes\/([^\/]+)/', $request->path(), $matches) === 1) {
            $slug = urldecode($matches[1]);
        }

        if ($slug) {
            return Competition::query()->where('slug', $slug)->first();
        }

        return Competition::query()
            ->where('slug', 'copa-do-mundo-2026-fifa-snapshot')
            ->orWhere('slug', 'copa-do-mundo-2026')
            ->orderByRaw("CASE WHEN slug = 'copa-do-mundo-2026-fifa-snapshot' THEN 0 ELSE 1 END")
            ->first()
            ?? Competition::query()->orderByDesc('season')->first();
    }

    private function item(string $type, GameMatch $match): array
    {
        $payload = $this->matchPayload->forMatch($match);
        $home = $match->homeTeam->short_name ?? $match->homeTeam->name;
        $away = $match->awayTeam->short_name ?? $match->awayTeam->name;

        return [
            'id' => "{$type}:{$match->slug}:{$match->updated_at?->timestamp}",
            'type' => $type,
            'title' => $type === 'upcoming'
                ? "{$home} x {$away}"
                : "{$home} {$match->home_score} x {$match->away_score} {$away}",
            'description' => $type === 'upcoming'
                ? 'Jogo programado'
                : 'Resultado atualizado',
            'href' => route('matches.show', $match->slug, false),
            'match' => $payload,
        ];
    }
}
