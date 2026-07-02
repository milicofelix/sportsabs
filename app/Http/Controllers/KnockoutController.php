<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\KnockoutBracket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KnockoutController extends Controller
{
    public function index(Request $request, KnockoutBracket $knockoutBracket): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : Competition::query()->where('slug', 'copa-do-mundo-2026-fifa-snapshot')->first()
                ?? Competition::query()->firstOrFail();

        return Inertia::render('Knockout', [
            'competition' => [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
                'can_edit_scores' => $competition->allowsScoreEditing(),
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
                    'can_edit_scores' => $competition->allowsScoreEditing(),
                ])
                ->all(),
            'bracket' => $knockoutBracket->forCompetition($competition),
        ]);
    }

    public function update(Request $request, Competition $competition, KnockoutBracket $knockoutBracket): RedirectResponse
    {
        if (! $competition->allowsScoreEditing()) {
            return back()->withErrors([
                'score' => 'Placares de copas historicas ficam bloqueados para edicao.',
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
            'home_score' => ['required', 'integer', 'min:0', 'max:99'],
            'away_score' => ['required', 'integer', 'min:0', 'max:99'],
            'home_penalty_score' => ['nullable', 'integer', 'min:0', 'max:99'],
            'away_penalty_score' => ['nullable', 'integer', 'min:0', 'max:99'],
        ]);

        try {
            $knockoutBracket->updateResult(
                $competition,
                $validated['code'],
                $validated['home_score'],
                $validated['away_score'],
                $validated['home_penalty_score'] ?? null,
                $validated['away_penalty_score'] ?? null,
            );
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors([
                'score' => $exception->getMessage(),
            ]);
        }

        return back()->with('status', "Placar {$validated['code']} atualizado.");
    }
}
