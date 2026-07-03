import { Head, Link, router, usePage } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, Clock3, ListPlus, Save, Trophy, X } from 'lucide-react';
import { useState } from 'react';
import { AppShell } from '../Components/AppShell';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { MatchSummary, TeamSummary } from '../types';

type CompetitionFilter = {
    name: string;
    slug: string;
    country?: string | null;
    can_edit_scores?: boolean;
    matches_count: number;
};

type SportsEventFilter = {
    name: string;
    slug: string;
    sport: string;
    competitions_count: number;
};

type MatchWithCompetition = MatchSummary & {
    competition: Pick<CompetitionFilter, 'name' | 'slug' | 'can_edit_scores'>;
    home_players: PlayerSummary[];
    away_players: PlayerSummary[];
    event_stats: Record<string, EventStat>;
};

type PlayerSummary = {
    id: number;
    name: string;
    position?: string | null;
    shirt_number?: number | null;
};

type EventStat = {
    goals: number;
    assists: number;
};

type Props = {
    filters: {
        event?: string;
        competition?: string;
        status?: string;
    };
    competition?: CompetitionFilter | null;
    events: SportsEventFilter[];
    competitions: CompetitionFilter[];
    matches: MatchWithCompetition[];
};

type SharedProps = {
    flash?: {
        status?: string | null;
    };
    errors?: {
        score?: string;
        events?: string;
    };
};

const statusFilters = [
    { label: 'Todos', value: '' },
    { label: 'Proximos', value: 'scheduled' },
    { label: 'Encerrados', value: 'finished' },
];

export default function Matches({ competition, filters, events, competitions, matches }: Props) {
    const { errors, flash } = usePage<SharedProps>().props;
    const scheduledCount = matches.filter((match) => match.status === 'scheduled').length;
    const finishedCount = matches.filter((match) => match.status === 'finished').length;
    const groupedMatches = groupByDate(matches);
    const [eventMatch, setEventMatch] = useState<MatchWithCompetition | null>(null);

    return (
        <AppShell competitionCountry={competition?.country} competitionName="Jogos">
            <Head title="Jogos" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">Central de jogos</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Calendario e resultados</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Consulte jogos por competicao e status. Esta tela vira a base para calendario, alertas e filtros por time.
                        </p>
                    </div>

                    <div className="grid grid-cols-3 gap-3 max-sm:grid-cols-1">
                        <Metric icon={CalendarDays} label="Jogos" value={matches.length} />
                        <Metric icon={Clock3} label="Proximos" value={scheduledCount} />
                        <Metric icon={CheckCircle2} label="Encerrados" value={finishedCount} />
                    </div>
                </div>
            </section>

            {(flash?.status || errors?.score || errors?.events) && (
                <div className={`mb-6 rounded-lg border p-4 text-sm font-bold ${
                    errors?.score || errors?.events ? 'border-red-300/30 bg-red-500/10 text-red-100' : 'border-[#29c65f]/35 bg-[#29c65f]/12 text-[#9df6b7]'
                }`}>
                    {errors?.score ?? errors?.events ?? flash?.status}
                </div>
            )}

            <section className="mb-6 grid gap-4 xl:grid-cols-[1fr_auto]">
                <div className="flex gap-3 overflow-x-auto pb-1 xl:col-span-2">
                    {events.map((event) => (
                        <FilterLink
                            key={event.slug}
                            active={filters.event === event.slug}
                            href={filterHref({ event: event.slug, status: filters.status, competition: '' })}
                        >
                            {event.name}
                        </FilterLink>
                    ))}
                </div>
                <div className="flex gap-3 overflow-x-auto pb-1">
                    <FilterLink active={!filters.competition} href={filterHref({ ...filters, competition: '' })}>
                        Todas edicoes
                    </FilterLink>
                    {competitions.map((competition) => (
                        <FilterLink
                            key={competition.slug}
                            active={filters.competition === competition.slug}
                            href={filterHref({ ...filters, competition: competition.slug })}
                        >
                            {competition.name}
                        </FilterLink>
                    ))}
                </div>

                <div className="flex gap-2">
                    {statusFilters.map((status) => (
                        <FilterLink
                            key={status.value || 'all'}
                            active={(filters.status ?? '') === status.value}
                            href={filterHref({ ...filters, status: status.value })}
                        >
                            {status.label}
                        </FilterLink>
                    ))}
                </div>
            </section>

            <section className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
                <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                    <Trophy className="h-5 w-5 text-[#29c65f]" />
                    <h2 className="text-base font-black text-white">Partidas</h2>
                </header>

                {groupedMatches.length ? (
                    <div className="divide-y divide-white/9">
                        {groupedMatches.map(([date, dateMatches]) => (
                            <div key={date}>
                                <div className="bg-[#0b131c] px-5 py-3 text-xs font-black uppercase text-white/54">{date}</div>
                                <div className="divide-y divide-white/8">
                                    {dateMatches.map((match) => (
                                        <MatchListRow key={match.slug} match={match} onOpenEvents={setEventMatch} />
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <p className="p-6 text-sm font-semibold text-white/58">Nenhum jogo encontrado para os filtros selecionados.</p>
                )}
            </section>

            {eventMatch && (
                <MatchEventsModal
                    match={eventMatch}
                    onClose={() => setEventMatch(null)}
                />
            )}
        </AppShell>
    );
}

function MatchListRow({ match, onOpenEvents }: { match: MatchWithCompetition; onOpenEvents: (match: MatchWithCompetition) => void }) {
    const isFinished = match.status === 'finished';
    const canEditScores = match.competition.can_edit_scores ?? true;
    const [homeScore, setHomeScore] = useState(match.home_score ?? '');
    const [awayScore, setAwayScore] = useState(match.away_score ?? '');

    const save = () => {
        if (!canEditScores) {
            return;
        }

        router.post(`/jogos/${match.slug}/placar`, {
            home_score: homeScore === '' ? null : Number(homeScore),
            away_score: awayScore === '' ? null : Number(awayScore),
        }, {
            preserveScroll: true,
        });
    };

    return (
        <div className="grid grid-cols-[110px_minmax(130px,1fr)_180px_minmax(130px,1fr)_minmax(150px,200px)_210px] items-center gap-4 px-5 py-4 text-sm text-white transition hover:bg-white/5 max-xl:grid-cols-[minmax(0,1fr)_180px_minmax(0,1fr)_210px] max-xl:[&_.match-meta]:hidden max-md:grid-cols-[minmax(0,1fr)_150px_minmax(0,1fr)] max-md:[&_.match-actions]:col-span-3 max-md:[&_.match-actions]:justify-start">
            <div className="match-meta text-white/54">
                <span>{formatTime(match.starts_at)}</span>
            </div>
            <TeamInline team={match.home_team} align="right" />
            <ScoreEditor
                awayScore={awayScore}
                homeScore={homeScore}
                isFinished={isFinished}
                setAwayScore={setAwayScore}
                setHomeScore={setHomeScore}
                readOnly={!canEditScores}
            />
            <TeamInline team={match.away_team} />
            <div className="match-meta min-w-0 text-right">
                <span className="block truncate font-semibold text-white/72">{match.competition.name}</span>
                {!canEditScores && <span className="mt-1 block text-xs font-black uppercase text-white/38">Somente leitura</span>}
                {match.venue && <span className="mt-1 block truncate text-xs text-white/42">{match.venue}</span>}
            </div>
            <div className="match-actions flex min-w-[190px] items-center justify-end gap-2">
                {canEditScores && (
                    <button
                        className="inline-flex h-9 w-[92px] shrink-0 items-center justify-center gap-2 rounded-md bg-[#29c65f] px-3 text-xs font-black text-white transition hover:bg-[#24b655]"
                        onClick={save}
                        type="button"
                    >
                        <Save className="h-4 w-4" />
                        Salvar
                    </button>
                )}
                {canEditScores && (
                    <button
                        className="inline-flex h-9 w-11 shrink-0 items-center justify-center rounded-md border border-white/10 text-white/62 transition hover:border-[#29c65f]/50 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                        disabled={match.status !== 'finished'}
                        onClick={() => onOpenEvents(match)}
                        title="Gols e assistencias"
                        type="button"
                    >
                        <ListPlus className="h-4 w-4" />
                    </button>
                )}
                <Link className="inline-flex h-9 w-11 shrink-0 items-center justify-center rounded-md border border-white/10 text-xs font-black text-white/62 transition hover:text-white" href={`/jogos/${match.slug}`}>
                    Ver
                </Link>
            </div>
        </div>
    );
}

function MatchEventsModal({ match, onClose }: { match: MatchWithCompetition; onClose: () => void }) {
    const [stats, setStats] = useState<Record<number, EventStat>>(() => {
        const initial: Record<number, EventStat> = {};

        for (const [playerId, stat] of Object.entries(match.event_stats ?? {})) {
            initial[Number(playerId)] = {
                goals: stat.goals ?? 0,
                assists: stat.assists ?? 0,
            };
        }

        return initial;
    });
    const homeTotals = teamTotals(match.home_players, stats);
    const awayTotals = teamTotals(match.away_players, stats);
    const homeGoalsOk = homeTotals.goals === (match.home_score ?? 0);
    const awayGoalsOk = awayTotals.goals === (match.away_score ?? 0);

    const setPlayerStat = (playerId: number, field: keyof EventStat, value: string) => {
        setStats((current) => ({
            ...current,
            [playerId]: {
                goals: current[playerId]?.goals ?? 0,
                assists: current[playerId]?.assists ?? 0,
                [field]: value === '' ? 0 : Number(value),
            },
        }));
    };

    const save = () => {
        router.post(`/jogos/${match.slug}/eventos`, {
            entries: [...match.home_players, ...match.away_players].map((player) => ({
                player_id: player.id,
                goals: stats[player.id]?.goals ?? 0,
                assists: stats[player.id]?.assists ?? 0,
            })),
        }, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/72 p-4 backdrop-blur-sm">
            <div className="max-h-[88vh] w-full max-w-5xl overflow-hidden rounded-lg border border-white/12 bg-[#0b131c] shadow-2xl shadow-black/40">
                <header className="flex items-center justify-between gap-4 border-b border-white/10 px-5 py-4">
                    <div>
                        <p className="text-xs font-black uppercase text-[#29c65f]">Gols e assistencias</p>
                        <h2 className="mt-1 text-lg font-black text-white">
                            {match.home_team.short_name} {match.home_score} x {match.away_score} {match.away_team.short_name}
                        </h2>
                    </div>
                    <button className="rounded-md border border-white/10 p-2 text-white/62 transition hover:text-white" onClick={onClose} type="button">
                        <X className="h-5 w-5" />
                    </button>
                </header>

                <div className="max-h-[calc(88vh-142px)] overflow-y-auto p-5">
                    <div className="grid gap-5 lg:grid-cols-2">
                        <TeamEventsPanel
                            expectedGoals={match.home_score ?? 0}
                            players={match.home_players}
                            stats={stats}
                            team={match.home_team}
                            totals={homeTotals}
                            onChange={setPlayerStat}
                        />
                        <TeamEventsPanel
                            expectedGoals={match.away_score ?? 0}
                            players={match.away_players}
                            stats={stats}
                            team={match.away_team}
                            totals={awayTotals}
                            onChange={setPlayerStat}
                        />
                    </div>
                </div>

                <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-white/10 px-5 py-4">
                    <span className={`text-sm font-bold ${homeGoalsOk && awayGoalsOk ? 'text-[#9df6b7]' : 'text-amber-200'}`}>
                        Gols: {homeTotals.goals}/{match.home_score ?? 0} e {awayTotals.goals}/{match.away_score ?? 0}
                    </span>
                    <div className="flex gap-2">
                        <button className="h-10 rounded-md border border-white/10 px-4 text-sm font-black text-white/62 transition hover:text-white" onClick={onClose} type="button">
                            Cancelar
                        </button>
                        <button className="inline-flex h-10 items-center gap-2 rounded-md bg-[#29c65f] px-4 text-sm font-black text-white transition hover:bg-[#24b655]" onClick={save} type="button">
                            <Save className="h-4 w-4" />
                            Salvar eventos
                        </button>
                    </div>
                </footer>
            </div>
        </div>
    );
}

function TeamEventsPanel({
    expectedGoals,
    onChange,
    players,
    stats,
    team,
    totals,
}: {
    expectedGoals: number;
    onChange: (playerId: number, field: keyof EventStat, value: string) => void;
    players: PlayerSummary[];
    stats: Record<number, EventStat>;
    team: TeamSummary;
    totals: EventStat;
}) {
    return (
        <section className="overflow-hidden rounded-lg border border-white/10">
            <header className="flex items-center justify-between gap-3 bg-white/5 px-4 py-3">
                <TeamInline team={team} />
                <span className="text-xs font-black uppercase text-white/54">
                    {totals.goals}/{expectedGoals} gols
                </span>
            </header>
            <div className="divide-y divide-white/8">
                {players.map((player) => (
                    <div key={player.id} className="grid grid-cols-[minmax(0,1fr)_72px_72px] items-center gap-3 px-4 py-3">
                        <div className="min-w-0">
                            <span className="block truncate text-sm font-bold text-white">{player.name}</span>
                            <span className="text-xs font-semibold text-white/42">{player.position ?? 'Jogador'}</span>
                        </div>
                        <SmallStatInput
                            label="Gol"
                            value={stats[player.id]?.goals ?? 0}
                            onChange={(value) => onChange(player.id, 'goals', value)}
                        />
                        <SmallStatInput
                            label="Ast"
                            value={stats[player.id]?.assists ?? 0}
                            onChange={(value) => onChange(player.id, 'assists', value)}
                        />
                    </div>
                ))}
            </div>
        </section>
    );
}

function SmallStatInput({ label, onChange, value }: { label: string; onChange: (value: string) => void; value: number }) {
    return (
        <label className="block">
            <span className="mb-1 block text-center text-[10px] font-black uppercase text-white/42">{label}</span>
            <input
                className="h-9 w-full rounded-md border border-white/10 bg-[#07111a] text-center text-sm font-black text-white outline-none transition focus:border-[#29c65f]"
                min={0}
                onChange={(event) => onChange(event.target.value)}
                type="number"
                value={value}
            />
        </label>
    );
}

function teamTotals(players: PlayerSummary[], stats: Record<number, EventStat>): EventStat {
    return players.reduce((totals, player) => ({
        goals: totals.goals + (stats[player.id]?.goals ?? 0),
        assists: totals.assists + (stats[player.id]?.assists ?? 0),
    }), { goals: 0, assists: 0 });
}

function ScoreEditor({
    awayScore,
    homeScore,
    isFinished,
    readOnly,
    setAwayScore,
    setHomeScore,
}: {
    awayScore: number | string;
    homeScore: number | string;
    isFinished: boolean;
    readOnly: boolean;
    setAwayScore: (value: string) => void;
    setHomeScore: (value: string) => void;
}) {
    return (
        <div className={`grid grid-cols-[1fr_auto_1fr] items-center gap-2 rounded-md px-2 py-1 ${
            isFinished ? 'bg-[#29c65f]/18 ring-1 ring-[#29c65f]/30' : 'bg-white/8 ring-1 ring-white/10'
        }`}>
            <ScoreInput readOnly={readOnly} value={homeScore} onChange={setHomeScore} />
            <span className="text-xs font-black text-white/58">x</span>
            <ScoreInput readOnly={readOnly} value={awayScore} onChange={setAwayScore} />
        </div>
    );
}

function ScoreInput({ onChange, readOnly, value }: { onChange: (value: string) => void; readOnly: boolean; value: number | string }) {
    return (
        <input
            className="h-8 w-full rounded-md border border-white/10 bg-[#07111a] text-center text-sm font-black text-white outline-none transition focus:border-[#29c65f] disabled:cursor-not-allowed disabled:bg-white/5 disabled:text-white/48"
            disabled={readOnly}
            min={0}
            onChange={(event) => onChange(event.target.value)}
            placeholder="-"
            type="number"
            value={value}
        />
    );
}

function TeamInline({ team, align = 'left' }: { team: TeamSummary; align?: 'left' | 'right' }) {
    return (
        <span className={`flex min-w-0 items-center gap-3 ${align === 'right' ? 'justify-end text-right' : ''}`}>
            {align === 'right' && <span className="truncate font-semibold">{team.name}</span>}
            <TeamAvatar team={team} />
            {align === 'left' && <span className="truncate font-semibold">{team.name}</span>}
        </span>
    );
}

function Metric({ icon: Icon, label, value }: { icon: typeof CalendarDays; label: string; value: number }) {
    return (
        <div className="min-w-32 rounded-md border border-white/10 bg-white/5 p-4 text-white">
            <Icon className="mb-3 h-5 w-5 text-[#29c65f]" />
            <span className="block text-2xl font-black">{value}</span>
            <span className="mt-1 block text-xs font-bold uppercase text-white/50">{label}</span>
        </div>
    );
}

function FilterLink({ active, href, children }: { active: boolean; href: string; children: React.ReactNode }) {
    return (
        <Link
            className={`whitespace-nowrap rounded-md border px-4 py-2 text-sm font-black transition ${
                active ? 'border-[#29c65f]/60 bg-[#29c65f]/15 text-[#29c65f]' : 'border-white/10 bg-white/5 text-white/62 hover:text-white'
            }`}
            href={href}
        >
            {children}
        </Link>
    );
}

function filterHref(filters: { event?: string; competition?: string; status?: string }) {
    const params = new URLSearchParams();

    if (filters.event) {
        params.set('event', filters.event);
    }

    if (filters.competition) {
        params.set('competition', filters.competition);
    }

    if (filters.status) {
        params.set('status', filters.status);
    }

    const query = params.toString();

    return query ? `/jogos?${query}` : '/jogos';
}

function groupByDate(matches: MatchWithCompetition[]): Array<[string, MatchWithCompetition[]]> {
    const grouped = new Map<string, MatchWithCompetition[]>();

    for (const match of matches) {
        const date = formatDate(match.starts_at);
        grouped.set(date, [...(grouped.get(date) ?? []), match]);
    }

    return Array.from(grouped.entries());
}

function formatDate(value?: string | null) {
    if (!value) {
        return 'Data a definir';
    }

    return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'long', weekday: 'long' }).format(new Date(value));
}

function formatTime(value?: string | null) {
    if (!value) {
        return '--:--';
    }

    return new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' }).format(new Date(value));
}
