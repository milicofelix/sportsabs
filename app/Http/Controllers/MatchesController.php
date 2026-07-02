<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Services\MatchResultUpdater;
use App\Support\MatchPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MatchesController extends Controller
{
    public function __invoke(Request $request, MatchPayload $matchPayload): Response
    {
        $competitionSlug = $request->string('competition')->toString();
        $status = $request->string('status')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;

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
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
            ] : null,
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
            'matches' => $matches,
        ]);
    }

    public function update(Request $request, GameMatch $match, MatchResultUpdater $matchResultUpdater): RedirectResponse
    {
        $match->loadMissing('competition');

        if (! $match->competition->allowsScoreEditing()) {
            return back()->withErrors([
                'score' => 'Placares de copas historicas ficam bloqueados para edicao.',
            ]);
        }

        $validated = $request->validate([
            'home_score' => ['nullable', 'integer', 'min:0', 'max:99', 'required_with:away_score'],
            'away_score' => ['nullable', 'integer', 'min:0', 'max:99', 'required_with:home_score'],
        ]);

        try {
            $matchResultUpdater->update(
                $match,
                array_key_exists('home_score', $validated) ? $validated['home_score'] : null,
                array_key_exists('away_score', $validated) ? $validated['away_score'] : null,
            );
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors([
                'score' => $exception->getMessage(),
            ]);
        }

        return back()->with('status', 'Placar atualizado.');
    }
}
