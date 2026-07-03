<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Support\KnockoutBracket;
use App\Support\SportsEventCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KnockoutController extends Controller
{
    public function index(Request $request, KnockoutBracket $knockoutBracket, SportsEventCatalog $events): Response
    {
        $eventSlug = $request->string('event')->toString();
        $competitionSlug = $request->string('competition')->toString();
        $requestedCompetition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;
        $activeEvent = $events->activeEventSlug($eventSlug !== '' ? $eventSlug : null, $requestedCompetition);
        $competition = $requestedCompetition ?? $events->competitionFor($activeEvent);
        $eventCompetitions = $events->competitionsForEvent($activeEvent);

        return Inertia::render('Knockout', [
            'filters' => [
                'event' => $activeEvent,
                'competition' => $competition?->slug ?? '',
            ],
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
                'can_edit_scores' => $competition->allowsScoreEditing(),
            ] : null,
            'events' => $events->events($activeEvent),
            'competitions' => $eventCompetitions
                ->map(fn (Competition $competition) => [
                    'name' => $competition->name,
                    'slug' => $competition->slug,
                    'country' => $competition->country,
                    'teams_count' => $competition->teams_count,
                    'matches_count' => $competition->matches_count,
                    'can_edit_scores' => $competition->allowsScoreEditing(),
                ])
                ->all(),
            'bracket' => $competition ? $knockoutBracket->forCompetition($competition) : ['rounds' => [], 'matches' => []],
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
