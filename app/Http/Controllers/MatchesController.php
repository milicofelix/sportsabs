<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Support\MatchPayload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MatchesController extends Controller
{
    public function __invoke(Request $request, MatchPayload $matchPayload): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $status = $request->string('status')->toString();

        $matches = GameMatch::query()
            ->with(['competition', 'homeTeam', 'awayTeam'])
            ->when($competitionSlug !== '', fn ($query) => $query
                ->whereHas('competition', fn ($competitionQuery) => $competitionQuery->where('slug', $competitionSlug)))
            ->when(in_array($status, ['scheduled', 'finished'], true), fn ($query) => $query->where('status', $status))
            ->orderByRaw("case when status = 'scheduled' then 0 else 1 end")
            ->orderBy('starts_at')
            ->get()
            ->map(fn (GameMatch $match) => $matchPayload->forMatch($match))
            ->all();

        return Inertia::render('Matches', [
            'filters' => [
                'competition' => $competitionSlug,
                'status' => $status,
            ],
            'competitions' => Competition::query()
                ->withCount('matches')
                ->orderBy('name')
                ->get()
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'matches_count' => $competition->matches_count,
                ])
                ->all(),
            'matches' => $matches,
        ]);
    }
}
