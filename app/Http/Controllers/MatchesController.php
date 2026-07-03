<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\GameMatch;
use App\Services\MatchEventsUpdater;
use App\Services\MatchResultUpdater;
use App\Support\MatchPayload;
use App\Support\SportsEventCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MatchesController extends Controller
{
    public function __invoke(Request $request, MatchPayload $matchPayload, SportsEventCatalog $events): Response
    {
        $eventSlug = $request->string('event')->toString();
        $competitionSlug = $request->string('competition')->toString();
        $status = $request->string('status')->toString();
        $competition = $competitionSlug !== ''
            ? Competition::query()->where('slug', $competitionSlug)->firstOrFail()
            : null;
        $activeEvent = $events->activeEventSlug($eventSlug !== '' ? $eventSlug : null, $competition);
        $eventCompetitions = $events->competitionsForEvent($activeEvent);

        $matches = GameMatch::query()
            ->with(['competition', 'homeTeam.players', 'awayTeam.players', 'events'])
            ->when($competitionSlug !== '', fn ($query) => $query
                ->whereHas('competition', fn ($competitionQuery) => $competitionQuery->where('slug', $competitionSlug)))
            ->when($competitionSlug === '', fn ($query) => $query->whereIn('competition_id', $eventCompetitions->pluck('id')))
            ->when(in_array($status, ['scheduled', 'finished'], true), fn ($query) => $query->where('status', $status))
            ->orderByRaw("case when status = 'scheduled' then 0 else 1 end")
            ->orderBy('starts_at')
            ->get()
            ->map(fn (GameMatch $match) => $matchPayload->forMatch($match))
            ->all();

        return Inertia::render('Matches', [
            'filters' => [
                'event' => $activeEvent,
                'competition' => $competitionSlug,
                'status' => $status,
            ],
            'competition' => $competition ? [
                'name' => $competition->name,
                'slug' => $competition->slug,
                'country' => $competition->country,
            ] : null,
            'events' => $events->events($activeEvent),
            'competitions' => $eventCompetitions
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

    public function updateEvents(Request $request, GameMatch $match, MatchEventsUpdater $matchEventsUpdater): RedirectResponse
    {
        $match->loadMissing('competition');

        if (! $match->competition->allowsScoreEditing()) {
            return back()->withErrors([
                'events' => 'Eventos de copas historicas ficam bloqueados para edicao.',
            ]);
        }

        $validated = $request->validate([
            'entries' => ['array'],
            'entries.*.player_id' => ['required', 'integer', 'exists:players,id'],
            'entries.*.goals' => ['required', 'integer', 'min:0', 'max:20'],
            'entries.*.assists' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        try {
            $matchEventsUpdater->update($match, $validated['entries'] ?? []);
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors([
                'events' => $exception->getMessage(),
            ]);
        }

        return back()->with('status', 'Eventos do jogo atualizados.');
    }
}
