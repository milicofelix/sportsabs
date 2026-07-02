<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\StatisticsLeaderboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function __invoke(Request $request, StatisticsLeaderboard $leaderboard): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;

        return Inertia::render('Statistics', [
            'filters' => [
                'competition' => $competitionSlug,
            ],
            'competitions' => Competition::query()
                ->withCount('matches')
                ->orderBy('name')
                ->get()
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'country' => $competition->country,
                    'matches_count' => $competition->matches_count,
                ])
                ->all(),
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
            ] : null,
            'topScorers' => $leaderboard->topScorers($competition),
            'topAssists' => $leaderboard->topAssists($competition),
            'cards' => $leaderboard->cards($competition),
        ]);
    }
}
