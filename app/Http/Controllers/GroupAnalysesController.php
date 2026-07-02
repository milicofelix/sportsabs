<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\GroupAnalysisAgent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GroupAnalysesController extends Controller
{
    public function __invoke(Request $request, GroupAnalysisAgent $agent): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : Competition::query()->where('slug', 'copa-do-mundo-2026-fifa-snapshot')->first()
                ?? Competition::query()->firstOrFail();
        $groups = $agent->forCompetition($competition);
        $group = $request->string('group')->toString();
        $selectedGroup = collect($groups)->pluck('group')->contains($group)
            ? $group
            : ($groups[0]['group'] ?? null);

        return Inertia::render('GroupAnalyses', [
            'filters' => [
                'competition' => $competition->slug,
                'group' => $selectedGroup,
            ],
            'competition' => [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'season' => $competition->season,
                'country' => $competition->country,
            ],
            'competitions' => Competition::query()
                ->withCount(['teams', 'matches'])
                ->orderBy('name')
                ->get()
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'country' => $competition->country,
                    'teams_count' => $competition->teams_count,
                    'matches_count' => $competition->matches_count,
                ])
                ->all(),
            'groups' => $groups,
        ]);
    }
}
