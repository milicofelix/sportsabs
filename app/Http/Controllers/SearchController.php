<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Models\Team;
use App\Support\MatchPayload;
use App\Support\NewsFeed;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __invoke(Request $request, MatchPayload $matchPayload, NewsFeed $newsFeed): Response
    {
        $query = $request->string('q')->trim()->toString();

        return Inertia::render('Search', [
            'query' => $query,
            'results' => $query === '' ? $this->emptyResults() : [
                'competitions' => Competition::query()
                    ->where('name', 'like', "%{$query}%")
                    ->orWhere('season', 'like', "%{$query}%")
                    ->orderBy('name')
                    ->limit(8)
                    ->get(['name', 'slug', 'season', 'sport'])
                    ->all(),
                'teams' => Team::query()
                    ->with('competition')
                    ->where('name', 'like', "%{$query}%")
                    ->orWhere('short_name', 'like', "%{$query}%")
                    ->orderBy('name')
                    ->limit(12)
                    ->get()
                    ->map(fn (Team $team) => [
                        ...$matchPayload->team($team),
                        'competition' => [
                            'name' => $team->competition->name,
                            'slug' => $team->competition->slug,
                        ],
                    ])
                    ->all(),
                'matches' => GameMatch::query()
                    ->with(['competition', 'homeTeam', 'awayTeam'])
                    ->whereHas('homeTeam', fn ($teamQuery) => $teamQuery->where('name', 'like', "%{$query}%"))
                    ->orWhereHas('awayTeam', fn ($teamQuery) => $teamQuery->where('name', 'like', "%{$query}%"))
                    ->orWhereHas('competition', fn ($competitionQuery) => $competitionQuery->where('name', 'like', "%{$query}%"))
                    ->orderBy('starts_at')
                    ->limit(12)
                    ->get()
                    ->map(fn (GameMatch $match) => $matchPayload->forMatch($match))
                    ->all(),
                'news' => $newsFeed->search($query)->take(8)->all(),
            ],
        ]);
    }

    private function emptyResults(): array
    {
        return [
            'competitions' => [],
            'teams' => [],
            'matches' => [],
            'news' => [],
        ];
    }
}
