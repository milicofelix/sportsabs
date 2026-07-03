import { Head, Link, router, usePage } from '@inertiajs/react';
import { ListPlus, Maximize2, Minimize2, Save, Trophy, X } from 'lucide-react';
import { AnimatePresence, motion } from 'motion/react';
import { Children, useEffect, useRef, useState, type ReactNode } from 'react';
import { AppShell } from '../Components/AppShell';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { TeamSummary } from '../types';

type CompetitionSummary = {
    name: string;
    slug: string;
    country?: string | null;
    can_edit_scores?: boolean;
    teams_count?: number;
    matches_count?: number;
};

type BracketMatch = {
    code: string;
    round: string;
    stage: string;
    home: TeamSummary | null;
    away: TeamSummary | null;
    home_score: number | null;
    away_score: number | null;
    home_penalty_score: number | null;
    away_penalty_score: number | null;
    starts_at?: string | null;
    status: string;
    stored_slug?: string | null;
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

type BracketRound = {
    key: string;
    label: string;
    matches: BracketMatch[];
};

type SportsEventFilter = {
    name: string;
    slug: string;
    sport: string;
    competitions_count: number;
};

type Props = {
    filters: {
        event?: string;
        competition?: string;
    };
    competition?: CompetitionSummary | null;
    events: SportsEventFilter[];
    competitions: CompetitionSummary[];
    bracket: {
        rounds: BracketRound[];
    };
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

const worldCup2026Layout = {
    left: [
        { title: 'Segundas de final', codes: ['J74', 'J77', 'J73', 'J75', 'J83', 'J84', 'J81', 'J82'], level: 'round32' },
        { title: 'Oitavas de final', codes: ['J89', 'J90', 'J93', 'J94'], level: 'round16' },
        { title: 'Quartas de final', codes: ['J97', 'J98'], level: 'quarter' },
        { title: 'Semifinal', codes: ['J101'], level: 'semi' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J102'], level: 'semi' },
        { title: 'Quartas de final', codes: ['J99', 'J100'], level: 'quarter' },
        { title: 'Oitavas de final', codes: ['J91', 'J92', 'J95', 'J96'], level: 'round16' },
        { title: 'Segundas de final', codes: ['J76', 'J78', 'J79', 'J80', 'J86', 'J88', 'J85', 'J87'], level: 'round32' },
    ],
};

const worldCup2022Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J49', 'J50', 'J53', 'J54'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J57', 'J58'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J59', 'J60'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J55', 'J56', 'J51', 'J52'], level: 'round16Base' },
    ],
};

const worldCup2014Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J53', 'J54', 'J49', 'J50'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J57', 'J58'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J59', 'J60'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J55', 'J56', 'J51', 'J52'], level: 'round16Base' },
    ],
};

const worldCup2010Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J53', 'J54', 'J49', 'J50'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J57', 'J58'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J59', 'J60'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J51', 'J52', 'J55', 'J56'], level: 'round16Base' },
    ],
};

const worldCup2006Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J49', 'J50', 'J53', 'J54'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J57', 'J58'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J59', 'J60'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J51', 'J52', 'J55', 'J56'], level: 'round16Base' },
    ],
};

const worldCup2002Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J50', 'J54', 'J49', 'J53'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J57', 'J58'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J59', 'J60'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J52', 'J56', 'J51', 'J55'], level: 'round16Base' },
    ],
};

const worldCup1998Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J50', 'J52', 'J54', 'J56'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J58', 'J59'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J57', 'J60'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J49', 'J51', 'J53', 'J55'], level: 'round16Base' },
    ],
};

const worldCup1994Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J53', 'J54', 'J52', 'J51'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J58', 'J60'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J59', 'J57'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J56', 'J49', 'J55', 'J50'], level: 'round16Base' },
    ],
};

const worldCup1990Layout = {
    left: [
        { title: 'Oitavas de final', codes: ['J50', 'J52', 'J49', 'J56'], level: 'round16Base' },
        { title: 'Quartas de final', codes: ['J59', 'J60'], level: 'quarterBase' },
        { title: 'Semifinal', codes: ['J62'], level: 'semiBase' },
    ],
    right: [
        { title: 'Semifinal', codes: ['J61'], level: 'semiBase' },
        { title: 'Quartas de final', codes: ['J57', 'J58'], level: 'quarterBase' },
        { title: 'Oitavas de final', codes: ['J51', 'J55', 'J53', 'J54'], level: 'round16Base' },
    ],
};

const levelSpacing: Record<string, { gap: number; paddingTop: number }> = {
    round32: { gap: 20, paddingTop: 0 },
    round16: { gap: 94, paddingTop: 77 },
    quarter: { gap: 315, paddingTop: 214 },
    semi: { gap: 0, paddingTop: 462 },
    round16Base: { gap: 20, paddingTop: 0 },
    quarterBase: { gap: 94, paddingTop: 77 },
    semiBase: { gap: 0, paddingTop: 214 },
};

export default function Knockout({ bracket, competition, competitions, events, filters }: Props) {
    const { errors, flash } = usePage<SharedProps>().props;
    const bracketScrollerRef = useRef<HTMLElement | null>(null);
    const [isFocusMode, setIsFocusMode] = useState(false);
    const matches = Object.fromEntries(bracket.rounds.flatMap((round) => round.matches).map((match) => [match.code, match]));
    const competitionSlug = competition?.slug ?? '';
    const visualLayout = visualLayoutFor(competitionSlug, matches);
    const finalMatch = matches.J104 ?? matches.J64;
    const thirdPlaceMatch = matches.J103 ?? matches.J63;
    const canEditScores = competition?.can_edit_scores ?? false;
    const sideColumnCount = visualLayout.left.length;
    const champion = winnerTeam(finalMatch);
    const championSignature = champion && finalMatch
        ? `${competitionSlug}-${finalMatch.code}-${champion.slug}-${finalMatch.home_score}-${finalMatch.away_score}-${finalMatch.home_penalty_score ?? 'x'}-${finalMatch.away_penalty_score ?? 'x'}`
        : null;
    const [celebration, setCelebration] = useState<{ signature: string; team: TeamSummary } | null>(null);
    const [eventMatch, setEventMatch] = useState<BracketMatch | null>(null);

    useEffect(() => {
        const scroller = bracketScrollerRef.current;

        if (!scroller) {
            return;
        }

        scroller.scrollLeft = Math.max((scroller.scrollWidth - scroller.clientWidth) / 2, 0);
    }, [competitionSlug, isFocusMode]);

    useEffect(() => {
        document.body.style.overflow = isFocusMode ? 'hidden' : '';

        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsFocusMode(false);
            }
        };

        window.addEventListener('keydown', closeOnEscape);

        return () => {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', closeOnEscape);
        };
    }, [isFocusMode]);

    useEffect(() => {
        if (!champion || !championSignature) {
            return;
        }

        const storageKey = `arena-abs-champion-celebration:${championSignature}`;

        if (window.sessionStorage.getItem(storageKey)) {
            return;
        }

        window.sessionStorage.setItem(storageKey, 'shown');
        setCelebration({ signature: championSignature, team: champion });

        const timeout = window.setTimeout(() => setCelebration(null), 5600);

        return () => window.clearTimeout(timeout);
    }, [champion, championSignature]);

    return (
        <AppShell competitionCountry={competition?.country} competitionName="Mata-mata">
            <Head title="Mata-mata" />
            <ChampionCelebration celebration={celebration} />

            <section className="mb-6 rounded-lg border border-white/10 bg-slate-900/80 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-emerald-400">{competition?.name ?? 'Evento sem registros'}</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Chave do mata-mata</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            {canEditScores
                                ? 'Edite o placar, salve o resultado e o vencedor avanca automaticamente na chave.'
                                : 'Copas historicas ficam em modo consulta para preservar os placares oficiais.'}
                        </p>
                    </div>
                    <div className="rounded-lg border border-white/10 bg-white/5 p-4 text-white">
                        <Trophy className="mb-3 h-5 w-5 text-emerald-400" />
                        <span className="block text-2xl font-black">{bracket.rounds.reduce((total, round) => total + round.matches.length, 0)}</span>
                        <span className="mt-1 block text-xs font-bold uppercase text-white/50">Jogos</span>
                    </div>
                </div>
            </section>

            {(flash?.status || errors?.score || errors?.events) && (
                <div className={`mb-6 rounded-lg border p-4 text-sm font-bold ${
                    errors?.score || errors?.events ? 'border-red-300/30 bg-red-500/10 text-red-100' : 'border-emerald-400/35 bg-emerald-500/10 text-emerald-100'
                }`}>
                    {errors?.score ?? errors?.events ?? flash?.status}
                </div>
            )}

            <section className="mb-6 flex gap-3 overflow-x-auto pb-1">
                {events.map((event) => (
                    <Link
                        key={event.slug}
                        className={`whitespace-nowrap rounded-md border px-4 py-2 text-sm font-black transition ${
                            filters.event === event.slug
                                ? 'border-emerald-400/60 bg-emerald-500/15 text-emerald-400'
                                : 'border-white/10 bg-white/5 text-white/62 hover:text-white'
                        }`}
                        href={`/mata-mata?event=${event.slug}`}
                    >
                        {event.name}
                    </Link>
                ))}
            </section>

            <section className="mb-6 flex gap-3 overflow-x-auto pb-1">
                {competitions.map((item) => (
                    <Link
                        key={item.slug}
                        className={`whitespace-nowrap rounded-md border px-4 py-2 text-sm font-black transition ${
                            competition.slug === item.slug
                                ? 'border-emerald-400/60 bg-emerald-500/15 text-emerald-400'
                                : 'border-white/10 bg-white/5 text-white/62 hover:text-white'
                        }`}
                        href={`/mata-mata?event=${filters.event ?? ''}&competition=${item.slug}`}
                    >
                        {item.name}
                    </Link>
                ))}
            </section>

            {competition ? (
            <section
                ref={bracketScrollerRef}
                className={`${isFocusMode ? 'fixed inset-0 z-[80] overflow-auto rounded-none border-0 p-6' : 'overflow-x-auto rounded-lg border border-white/10 p-8 shadow-2xl shadow-black/15'} bg-slate-100`}
                style={{
                    backgroundColor: '#f1f5f9',
                    height: isFocusMode ? '100dvh' : undefined,
                    zIndex: isFocusMode ? 80 : undefined,
                }}
            >
                <div
                    className="sticky left-0 top-0 z-20 mb-8 flex min-w-[320px] items-center justify-between gap-4 rounded-lg border bg-white/92 p-3 shadow-lg shadow-slate-900/10 backdrop-blur"
                    style={{ backgroundColor: 'rgba(255, 255, 255, 0.92)', borderColor: '#cbd5e1' }}
                >
                    <div>
                        <p className="text-xs font-black uppercase text-emerald-600" style={{ color: '#059669' }}>{competition.name}</p>
                        <h2 className="text-xl font-black text-slate-950" style={{ color: '#0f172a' }}>Chave do mata-mata</h2>
                    </div>
                    <button
                        aria-label={isFocusMode ? 'Sair da tela cheia' : 'Expandir chave em tela cheia'}
                        className="inline-flex h-10 w-10 items-center justify-center rounded-md border bg-white text-slate-700 shadow-sm transition hover:border-emerald-500 hover:text-emerald-700"
                        onClick={() => setIsFocusMode((current) => !current)}
                        style={{ borderColor: '#cbd5e1', color: '#334155' }}
                        title={isFocusMode ? 'Sair da tela cheia' : 'Expandir chave'}
                        type="button"
                    >
                        {isFocusMode ? <Minimize2 className="h-5 w-5" /> : <Maximize2 className="h-5 w-5" />}
                    </button>
                </div>

                <div className="min-w-[2400px]">
                    <div
                        className="grid items-start gap-7"
                        style={{
                            gridTemplateColumns: `repeat(${sideColumnCount}, 220px) 520px repeat(${sideColumnCount}, 220px)`,
                        }}
                    >
                        {visualLayout.left.map((column) => (
                            <BracketColumn canEditScores={canEditScores} key={`left-${column.level}`} column={column} competitionSlug={competition.slug} matches={matches} onOpenEvents={setEventMatch} side="left" />
                        ))}

                        <CenterPodium canEditScores={canEditScores} competition={competition} finalMatch={finalMatch} onOpenEvents={setEventMatch} thirdPlaceMatch={thirdPlaceMatch} />

                        {visualLayout.right.map((column) => (
                            <BracketColumn canEditScores={canEditScores} key={`right-${column.level}`} column={column} competitionSlug={competition.slug} matches={matches} onOpenEvents={setEventMatch} side="right" />
                        ))}
                    </div>
                </div>
            </section>
            ) : (
                <section className="rounded-lg border border-white/10 bg-slate-900/80 p-8 text-center shadow-2xl shadow-black/10">
                    <h2 className="text-xl font-black text-white">Nenhuma chave encontrada</h2>
                    <p className="mt-2 text-sm font-semibold text-white/58">Este evento ainda nao possui competicoes ou mata-mata cadastrado.</p>
                </section>
            )}
            {eventMatch && <KnockoutEventsModal match={eventMatch} onClose={() => setEventMatch(null)} />}
        </AppShell>
    );
}

function visualLayoutFor(competitionSlug: string, matches: Record<string, BracketMatch>) {
    if (!matches.J49) {
        return worldCup2026Layout;
    }

    if (competitionSlug.includes('1994')) {
        return worldCup1994Layout;
    }

    if (competitionSlug.includes('1990')) {
        return worldCup1990Layout;
    }

    if (competitionSlug.includes('1998')) {
        return worldCup1998Layout;
    }

    if (competitionSlug.includes('2002')) {
        return worldCup2002Layout;
    }

    if (competitionSlug.includes('2006')) {
        return worldCup2006Layout;
    }

    if (competitionSlug.includes('2010')) {
        return worldCup2010Layout;
    }

    if (competitionSlug.includes('2014')) {
        return worldCup2014Layout;
    }

    return worldCup2022Layout;
}

function chunk<T>(items: T[], size: number): T[][] {
    const groups: T[][] = [];

    for (let index = 0; index < items.length; index += size) {
        groups.push(items.slice(index, index + size));
    }

    return groups;
}

function BracketColumn({
    canEditScores,
    column,
    competitionSlug,
    matches,
    onOpenEvents,
    side,
}: {
    canEditScores: boolean;
    column: { title: string; codes: string[]; level: string };
    competitionSlug: string;
    matches: Record<string, BracketMatch>;
    onOpenEvents: (match: BracketMatch) => void;
    side: 'left' | 'right';
}) {
    const spacing = levelSpacing[column.level];
    const codeGroups = chunk(column.codes, 2);

    return (
        <div className="relative">
            {column.title && (
                <h3
                    className="absolute left-0 right-0 h-5 text-center text-sm font-bold text-slate-600"
                    style={{ color: '#475569', top: spacing.paddingTop }}
                >
                    {column.title}
                </h3>
            )}
            <div className="flex flex-col" style={{ gap: spacing.gap, paddingTop: spacing.paddingTop + 40 }}>
                {codeGroups.map((codes) => (
                    <ConnectorGroup itemGap={spacing.gap} key={codes.join('-')} side={side}>
                        {codes.map((code) => (
                            <MatchCard canEditScores={canEditScores} compact competitionSlug={competitionSlug} key={code} match={matches[code]} onOpenEvents={onOpenEvents} side={side} />
                        ))}
                    </ConnectorGroup>
                ))}
            </div>
        </div>
    );
}

function CenterPodium({
    canEditScores,
    competition,
    finalMatch,
    onOpenEvents,
    thirdPlaceMatch,
}: {
    canEditScores: boolean;
    competition: CompetitionSummary;
    finalMatch?: BracketMatch;
    onOpenEvents: (match: BracketMatch) => void;
    thirdPlaceMatch?: BracketMatch;
}) {
    return (
        <div className="pt-24">
            <div className="relative mx-auto mb-6 flex items-center justify-center overflow-visible" style={{ height: 300 }}>
                <div
                    className="absolute inset-x-10 bottom-6 h-20 rounded-full blur-md"
                    style={{ background: 'radial-gradient(circle, rgba(157,116,24,0.34), rgba(157,116,24,0) 70%)' }}
                />
                <img
                    alt="Taca da Copa do Mundo"
                    className="relative z-10 w-auto object-contain"
                    style={{ filter: 'drop-shadow(0 26px 30px rgba(126,91,8,0.34))', height: 300 }}
                    src="/images/world-cup-trophy.png"
                />
            </div>

            <div className="space-y-7">
                {finalMatch && (
                    <div>
                        <h3 className="mb-3 text-center text-base font-black text-slate-700" style={{ color: '#334155' }}>Final</h3>
                        <FinalMatchCard canEditScores={canEditScores} competitionSlug={competition.slug} match={finalMatch} onOpenEvents={onOpenEvents} />
                    </div>
                )}

                {thirdPlaceMatch && (
                    <div>
                        <h3 className="mb-3 text-center text-base font-black text-slate-700" style={{ color: '#334155' }}>Decisao do 3º lugar</h3>
                        <MatchCard canEditScores={canEditScores} competitionSlug={competition.slug} match={thirdPlaceMatch} onOpenEvents={onOpenEvents} side="center" />
                    </div>
                )}
            </div>
        </div>
    );
}

function FinalMatchCard({ canEditScores, competitionSlug, match, onOpenEvents }: { canEditScores: boolean; competitionSlug: string; match: BracketMatch; onOpenEvents: (match: BracketMatch) => void }) {
    const [homeScore, setHomeScore] = useState(match.home_score ?? '');
    const [awayScore, setAwayScore] = useState(match.away_score ?? '');
    const [homePenaltyScore, setHomePenaltyScore] = useState(match.home_penalty_score ?? '');
    const [awayPenaltyScore, setAwayPenaltyScore] = useState(match.away_penalty_score ?? '');
    const locked = !canEditScores || !match.home || !match.away;
    const regularScoreIncomplete = homeScore === '' || awayScore === '';
    const showPenaltyFields = shouldShowPenaltyFields(homeScore, awayScore, homePenaltyScore, awayPenaltyScore);
    const penaltyScoreIncomplete = showPenaltyFields && (homePenaltyScore === '' || awayPenaltyScore === '');
    const winner = winnerSide(match);
    const canEditEvents = canEditScores && match.status === 'finished' && Boolean(match.stored_slug);

    useEffect(() => {
        setHomeScore(match.home_score ?? '');
        setAwayScore(match.away_score ?? '');
        setHomePenaltyScore(match.home_penalty_score ?? '');
        setAwayPenaltyScore(match.away_penalty_score ?? '');
    }, [match.code, match.home_score, match.away_score, match.home_penalty_score, match.away_penalty_score]);

    const save = () => {
        if (locked || !competitionSlug || regularScoreIncomplete) {
            return;
        }

        router.post(`/mata-mata/${competitionSlug}/placar`, {
            code: match.code,
            home_score: Number(homeScore),
            away_score: Number(awayScore),
            home_penalty_score: showPenaltyFields ? Number(homePenaltyScore) : null,
            away_penalty_score: showPenaltyFields ? Number(awayPenaltyScore) : null,
        }, {
            preserveScroll: true,
        });
    };

    return (
        <motion.article
            animate={winner ? { boxShadow: ['0 10px 18px rgba(15, 23, 42, 0.10)', '0 0 34px rgba(245, 158, 11, 0.40)', '0 10px 18px rgba(15, 23, 42, 0.10)'] } : undefined}
            className="rounded-md border bg-white p-3 shadow-lg shadow-slate-900/10"
            style={{ borderColor: winner ? '#f59e0b' : '#cbd5e1', color: '#0f172a' }}
            transition={{ duration: 1.8, repeat: winner ? 2 : 0 }}
        >
            <div className="mb-3 flex items-center justify-between text-[11px] font-black" style={{ color: '#475569' }}>
                <span>{match.code}</span>
                <span>{formatDate(match.starts_at)}</span>
            </div>
            <div className="grid items-center gap-2" style={{ gridTemplateColumns: '1fr 40px 1fr' }}>
                <FinalTeamLine align="right" isWinner={winner === 'home'} readOnly={!canEditScores} score={homeScore} setScore={setHomeScore} team={match.home} />
                <span className="text-center text-xs font-black" style={{ color: '#64748b' }}>x</span>
                <FinalTeamLine isWinner={winner === 'away'} readOnly={!canEditScores} score={awayScore} setScore={setAwayScore} team={match.away} />
            </div>
            {showPenaltyFields && (
                <PenaltyScoreFields
                    awayPenaltyScore={awayPenaltyScore}
                    homePenaltyScore={homePenaltyScore}
                    locked={locked}
                    setAwayPenaltyScore={setAwayPenaltyScore}
                    setHomePenaltyScore={setHomePenaltyScore}
                />
            )}
            {canEditScores ? (
                <button
                    className="mt-3 inline-flex h-9 w-full items-center justify-center gap-2 rounded-md bg-emerald-500 px-3 text-xs font-black text-white transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500"
                    disabled={locked || regularScoreIncomplete || penaltyScoreIncomplete}
                    onClick={save}
                    style={{ backgroundColor: locked || regularScoreIncomplete || penaltyScoreIncomplete ? '#cbd5e1' : '#22c55e', color: locked || regularScoreIncomplete || penaltyScoreIncomplete ? '#64748b' : '#ffffff' }}
                    type="button"
                >
                    <Save className="h-4 w-4" />
                    Salvar placar
                </button>
            ) : (
                <p className="mt-3 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-center text-[11px] font-black uppercase text-slate-500">Somente leitura</p>
            )}
            {canEditScores && (
                <button
                    className="mt-2 inline-flex h-9 w-full items-center justify-center gap-2 rounded-md border border-slate-300 bg-white px-3 text-xs font-black text-slate-600 transition hover:border-emerald-500 hover:text-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                    disabled={!canEditEvents}
                    onClick={() => onOpenEvents(match)}
                    type="button"
                >
                    <ListPlus className="h-4 w-4" />
                    Gols e assists
                </button>
            )}
        </motion.article>
    );
}

function FinalTeamLine({
    align = 'left',
    score,
    setScore,
    team,
    isWinner = false,
    readOnly,
}: {
    align?: 'left' | 'right';
    isWinner?: boolean;
    readOnly: boolean;
    score: number | string;
    setScore: (value: string) => void;
    team: TeamSummary | null;
}) {
    return (
        <div className={`grid items-center gap-2 ${align === 'right' ? 'text-right' : ''}`} style={{ gridTemplateColumns: align === 'right' ? '44px 1fr' : '1fr 44px' }}>
            {align === 'left' && (
                <motion.div
                    animate={isWinner ? { scale: [1, 1.04, 1] } : undefined}
                    className="flex h-10 min-w-0 items-center gap-2 rounded-md border bg-slate-50 px-2"
                    style={{ backgroundColor: isWinner ? '#ecfdf5' : '#f8fafc', borderColor: isWinner ? '#10b981' : '#cbd5e1' }}
                    transition={{ duration: 0.9, repeat: isWinner ? 1 : 0 }}
                >
                    {team ? <TeamAvatar team={team} size="sm" variant="light" /> : <span className="h-5 w-5 rounded-sm bg-slate-100 ring-1 ring-slate-300" />}
                    <motion.span
                        key={`${team?.slug ?? 'empty'}-${isWinner ? 'winner' : 'regular'}`}
                        animate={team ? { opacity: 1, x: 0 } : undefined}
                        className="truncate text-xs font-black"
                        initial={team ? { opacity: 0, x: -8 } : undefined}
                        style={{ color: isWinner ? '#047857' : team ? '#0f172a' : '#64748b' }}
                    >
                        {team?.short_name ?? team?.name ?? 'A definir'}
                    </motion.span>
                </motion.div>
            )}
            <input
                className="h-10 rounded-md border bg-white text-center text-sm font-black outline-none focus:border-emerald-500 disabled:bg-slate-100 disabled:text-slate-400"
                disabled={!team || readOnly}
                min={0}
                onChange={(event) => setScore(event.target.value)}
                style={{
                    backgroundColor: team ? '#ffffff' : '#f1f5f9',
                    borderColor: '#cbd5e1',
                    color: team ? '#0f172a' : '#94a3b8',
                }}
                type="number"
                value={score}
            />
            {align === 'right' && (
                <motion.div
                    animate={isWinner ? { scale: [1, 1.04, 1] } : undefined}
                    className="flex h-10 min-w-0 items-center justify-end gap-2 rounded-md border bg-slate-50 px-2"
                    style={{ backgroundColor: isWinner ? '#ecfdf5' : '#f8fafc', borderColor: isWinner ? '#10b981' : '#cbd5e1' }}
                    transition={{ duration: 0.9, repeat: isWinner ? 1 : 0 }}
                >
                    <motion.span
                        key={`${team?.slug ?? 'empty'}-${isWinner ? 'winner' : 'regular'}`}
                        animate={team ? { opacity: 1, x: 0 } : undefined}
                        className="truncate text-xs font-black"
                        initial={team ? { opacity: 0, x: 8 } : undefined}
                        style={{ color: isWinner ? '#047857' : team ? '#0f172a' : '#64748b' }}
                    >
                        {team?.short_name ?? team?.name ?? 'A definir'}
                    </motion.span>
                    {team ? <TeamAvatar team={team} size="sm" variant="light" /> : <span className="h-5 w-5 rounded-sm bg-slate-100 ring-1 ring-slate-300" />}
                </motion.div>
            )}
        </div>
    );
}

function ConnectorGroup({ children, itemGap, side }: { children: ReactNode; itemGap: number; side: 'left' | 'right' }) {
    const items = Children.toArray(children);
    const groupRef = useRef<HTMLDivElement | null>(null);
    const itemRefs = useRef<(HTMLDivElement | null)[]>([]);
    const [centers, setCenters] = useState<number[]>([]);

    useEffect(() => {
        const group = groupRef.current;

        if (!group) {
            return;
        }

        const measure = () => {
            const groupRect = group.getBoundingClientRect();
            const nextCenters = itemRefs.current
                .slice(0, items.length)
                .map((item) => {
                    if (!item) {
                        return null;
                    }

                    const rect = item.getBoundingClientRect();

                    return rect.top + rect.height / 2 - groupRect.top;
                })
                .filter((center): center is number => center !== null);

            setCenters((current) => {
                if (current.length === nextCenters.length && current.every((center, index) => Math.abs(center - nextCenters[index]) < 0.5)) {
                    return current;
                }

                return nextCenters;
            });
        };

        measure();

        const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(measure) : null;
        observer?.observe(group);
        itemRefs.current.slice(0, items.length).forEach((item) => {
            if (item) {
                observer?.observe(item);
            }
        });
        window.addEventListener('resize', measure);

        return () => {
            observer?.disconnect();
            window.removeEventListener('resize', measure);
        };
    }, [items.length]);

    const connectorSide = side === 'left' ? 'right' : 'left';
    const inputSideOffset = -18;
    const outputSideOffset = -46;
    const firstCenter = centers[0] ?? 0;
    const lastCenter = centers[centers.length - 1] ?? firstCenter;
    const midpoint = centers.length > 1 ? firstCenter + (lastCenter - firstCenter) / 2 : firstCenter;

    return (
        <div className="relative" ref={groupRef}>
            {centers.length > 1 && (
                <>
                    <span
                        aria-hidden="true"
                        className="absolute z-0 w-px bg-slate-400"
                        style={{
                            [connectorSide]: inputSideOffset,
                            height: Math.max(lastCenter - firstCenter, 0),
                            top: firstCenter,
                        }}
                    />
                    <span
                        aria-hidden="true"
                        className="absolute z-0 h-px w-7 bg-slate-400"
                        style={{
                            [connectorSide]: outputSideOffset,
                            top: midpoint,
                        }}
                    />
                </>
            )}
            <div className="relative z-10 flex flex-col" style={{ gap: itemGap }}>
                {items.map((child, index) => (
                    <div className="relative" key={index} ref={(node) => { itemRefs.current[index] = node; }}>
                        <span
                            aria-hidden="true"
                            className="absolute top-1/2 z-0 h-px w-[18px] -translate-y-1/2 bg-slate-400"
                            style={{ [connectorSide]: inputSideOffset }}
                        />
                        {child}
                    </div>
                ))}
            </div>
        </div>
    );
}

function MatchCard({
    canEditScores,
    compact = false,
    competitionSlug,
    match,
    onOpenEvents,
    side,
}: {
    canEditScores: boolean;
    compact?: boolean;
    competitionSlug: string;
    match?: BracketMatch;
    onOpenEvents: (match: BracketMatch) => void;
    side: 'left' | 'right' | 'center';
}) {
    const [homeScore, setHomeScore] = useState(match?.home_score ?? '');
    const [awayScore, setAwayScore] = useState(match?.away_score ?? '');
    const [homePenaltyScore, setHomePenaltyScore] = useState(match?.home_penalty_score ?? '');
    const [awayPenaltyScore, setAwayPenaltyScore] = useState(match?.away_penalty_score ?? '');
    const locked = !canEditScores || !match?.home || !match?.away;
    const regularScoreIncomplete = homeScore === '' || awayScore === '';
    const showPenaltyFields = shouldShowPenaltyFields(homeScore, awayScore, homePenaltyScore, awayPenaltyScore);
    const penaltyScoreIncomplete = showPenaltyFields && (homePenaltyScore === '' || awayPenaltyScore === '');
    const winner = winnerSide(match);
    const canEditEvents = canEditScores && match?.status === 'finished' && Boolean(match?.stored_slug);

    useEffect(() => {
        setHomeScore(match?.home_score ?? '');
        setAwayScore(match?.away_score ?? '');
        setHomePenaltyScore(match?.home_penalty_score ?? '');
        setAwayPenaltyScore(match?.away_penalty_score ?? '');
    }, [match?.code, match?.home_score, match?.away_score, match?.home_penalty_score, match?.away_penalty_score]);

    const save = () => {
        if (locked || !match || !competitionSlug || regularScoreIncomplete) {
            return;
        }

        router.post(`/mata-mata/${competitionSlug}/placar`, {
            code: match.code,
            home_score: Number(homeScore),
            away_score: Number(awayScore),
            home_penalty_score: showPenaltyFields ? Number(homePenaltyScore) : null,
            away_penalty_score: showPenaltyFields ? Number(awayPenaltyScore) : null,
        }, {
            preserveScroll: true,
        });
    };

    if (!match) {
        return null;
    }

    return (
        <motion.article
            animate={winner ? { y: [0, -2, 0], boxShadow: ['0 10px 18px rgba(15, 23, 42, 0.10)', '0 0 28px rgba(16, 185, 129, 0.30)', '0 10px 18px rgba(15, 23, 42, 0.10)'] } : undefined}
            className="relative rounded-md border border-slate-300 bg-white p-2 text-slate-950 shadow-lg shadow-slate-900/10"
            style={{ borderColor: winner ? '#10b981' : '#cbd5e1', color: '#0f172a' }}
            transition={{ duration: 1.15, repeat: winner ? 1 : 0 }}
        >
            <div className="mb-2 flex items-center justify-between gap-2 text-[11px] font-black text-slate-600" style={{ color: '#475569' }}>
                <span className={`${side === 'right' ? 'order-2' : ''}`}>{match.code}</span>
                <span>{formatDate(match.starts_at)}</span>
            </div>
            <TeamLine isWinner={winner === 'home'} readOnly={!canEditScores} score={homeScore} setScore={setHomeScore} team={match.home} />
            <TeamLine isWinner={winner === 'away'} readOnly={!canEditScores} score={awayScore} setScore={setAwayScore} team={match.away} />
            {showPenaltyFields && (
                <PenaltyScoreFields
                    awayPenaltyScore={awayPenaltyScore}
                    compact={compact}
                    homePenaltyScore={homePenaltyScore}
                    locked={locked}
                    setAwayPenaltyScore={setAwayPenaltyScore}
                    setHomePenaltyScore={setHomePenaltyScore}
                />
            )}
            {!compact && canEditScores && (
                <div className="mt-3 grid grid-cols-[1fr_42px] gap-2">
                    <button
                        className="inline-flex h-9 items-center justify-center gap-2 rounded-md bg-emerald-500 px-3 text-xs font-black text-white transition hover:bg-emerald-600 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500"
                        disabled={locked || regularScoreIncomplete || penaltyScoreIncomplete}
                        onClick={save}
                        style={{ backgroundColor: locked || regularScoreIncomplete || penaltyScoreIncomplete ? '#cbd5e1' : '#22c55e', color: locked || regularScoreIncomplete || penaltyScoreIncomplete ? '#64748b' : '#ffffff' }}
                        type="button"
                    >
                        <Save className="h-4 w-4" />
                        Salvar placar
                    </button>
                    <button
                        className="inline-flex h-9 items-center justify-center rounded-md border border-slate-300 bg-white text-slate-600 transition hover:border-emerald-500 hover:text-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        disabled={!canEditEvents}
                        onClick={() => onOpenEvents(match)}
                        title="Gols e assistencias"
                        type="button"
                    >
                        <ListPlus className="h-4 w-4" />
                    </button>
                </div>
            )}
            {!compact && !canEditScores && (
                <p className="mt-3 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-center text-[11px] font-black uppercase text-slate-500">Somente leitura</p>
            )}
            {compact && canEditScores && (
                <div className="mt-2 grid grid-cols-[1fr_32px] gap-2">
                    <button
                        className="h-7 rounded-md border border-slate-300 text-[11px] font-black text-slate-600 transition hover:border-emerald-500 hover:text-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        disabled={locked || !competitionSlug || regularScoreIncomplete || penaltyScoreIncomplete}
                        onClick={save}
                        style={{
                            backgroundColor: locked || regularScoreIncomplete || penaltyScoreIncomplete ? '#f1f5f9' : '#ffffff',
                            borderColor: locked || regularScoreIncomplete || penaltyScoreIncomplete ? '#e2e8f0' : '#cbd5e1',
                            color: locked || regularScoreIncomplete || penaltyScoreIncomplete ? '#94a3b8' : '#475569',
                        }}
                        type="button"
                    >
                        Salvar
                    </button>
                    <button
                        className="inline-flex h-7 items-center justify-center rounded-md border border-slate-300 bg-white text-slate-600 transition hover:border-emerald-500 hover:text-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        disabled={!canEditEvents}
                        onClick={() => onOpenEvents(match)}
                        title="Gols e assistencias"
                        type="button"
                    >
                        <ListPlus className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}
            {compact && !canEditScores && (
                <p className="mt-2 h-7 rounded-md border border-slate-200 bg-slate-50 text-center text-[10px] font-black uppercase leading-7 text-slate-500">Leitura</p>
            )}
        </motion.article>
    );
}

function TeamLine({
    score,
    setScore,
    team,
    isWinner = false,
    readOnly,
}: {
    isWinner?: boolean;
    readOnly: boolean;
    score: number | string;
    setScore: (value: string) => void;
    team: TeamSummary | null;
}) {
    return (
        <div className="mt-1 grid items-center gap-2" style={{ gridTemplateColumns: '1fr 44px' }}>
            <motion.div
                animate={isWinner ? { scale: [1, 1.03, 1] } : undefined}
                className="flex h-9 min-w-0 items-center gap-2 rounded-md border border-slate-300 bg-slate-50 px-2"
                style={{ backgroundColor: isWinner ? '#ecfdf5' : '#f8fafc', borderColor: isWinner ? '#10b981' : '#cbd5e1' }}
                transition={{ duration: 0.85, repeat: isWinner ? 1 : 0 }}
            >
                {team ? <TeamAvatar team={team} size="sm" variant="light" /> : <span className="h-5 w-5 rounded-sm bg-slate-100 ring-1 ring-slate-300" />}
                <motion.span
                    key={`${team?.slug ?? 'empty'}-${isWinner ? 'winner' : 'regular'}`}
                    animate={team ? { opacity: 1, x: 0 } : undefined}
                    className={`truncate text-xs font-black ${team ? 'text-slate-950' : 'text-slate-500'}`}
                    initial={team ? { opacity: 0, x: -8 } : undefined}
                    style={{ color: isWinner ? '#047857' : team ? '#0f172a' : '#64748b' }}
                >
                    {team?.short_name ?? team?.name ?? 'A definir'}
                </motion.span>
            </motion.div>
            <input
                className="h-9 rounded-md border border-slate-300 bg-white text-center text-sm font-black text-slate-950 outline-none focus:border-emerald-500 disabled:bg-slate-100 disabled:text-slate-400"
                disabled={!team || readOnly}
                min={0}
                onChange={(event) => setScore(event.target.value)}
                style={{
                    backgroundColor: team ? '#ffffff' : '#f1f5f9',
                    borderColor: '#cbd5e1',
                    color: team ? '#0f172a' : '#94a3b8',
                }}
                type="number"
                value={score}
            />
        </div>
    );
}

function KnockoutEventsModal({ match, onClose }: { match: BracketMatch; onClose: () => void }) {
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
        if (!match.stored_slug) {
            return;
        }

        router.post(`/jogos/${match.stored_slug}/eventos`, {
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
        <div className="fixed inset-0 z-[130] flex items-center justify-center bg-slate-950/72 p-4 backdrop-blur-sm">
            <div className="max-h-[88vh] w-full max-w-5xl overflow-hidden rounded-lg border border-slate-300 bg-white shadow-2xl shadow-slate-950/30">
                <header className="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4">
                    <div>
                        <p className="text-xs font-black uppercase text-emerald-600">Gols e assistencias</p>
                        <h2 className="mt-1 text-lg font-black text-slate-950">
                            {match.code} · {match.home?.short_name ?? match.home?.name} {match.home_score} x {match.away_score} {match.away?.short_name ?? match.away?.name}
                        </h2>
                    </div>
                    <button className="rounded-md border border-slate-200 p-2 text-slate-500 transition hover:text-slate-950" onClick={onClose} type="button">
                        <X className="h-5 w-5" />
                    </button>
                </header>

                <div className="max-h-[calc(88vh-142px)] overflow-y-auto p-5">
                    <div className="grid gap-5 lg:grid-cols-2">
                        <KnockoutTeamEventsPanel expectedGoals={match.home_score ?? 0} players={match.home_players} stats={stats} team={match.home} totals={homeTotals} onChange={setPlayerStat} />
                        <KnockoutTeamEventsPanel expectedGoals={match.away_score ?? 0} players={match.away_players} stats={stats} team={match.away} totals={awayTotals} onChange={setPlayerStat} />
                    </div>
                </div>

                <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4">
                    <span className={`text-sm font-bold ${homeTotals.goals === (match.home_score ?? 0) && awayTotals.goals === (match.away_score ?? 0) ? 'text-emerald-700' : 'text-amber-700'}`}>
                        Gols: {homeTotals.goals}/{match.home_score ?? 0} e {awayTotals.goals}/{match.away_score ?? 0}
                    </span>
                    <div className="flex gap-2">
                        <button className="h-10 rounded-md border border-slate-300 px-4 text-sm font-black text-slate-600 transition hover:text-slate-950" onClick={onClose} type="button">
                            Cancelar
                        </button>
                        <button className="inline-flex h-10 items-center gap-2 rounded-md bg-emerald-500 px-4 text-sm font-black text-white transition hover:bg-emerald-600" onClick={save} type="button">
                            <Save className="h-4 w-4" />
                            Salvar eventos
                        </button>
                    </div>
                </footer>
            </div>
        </div>
    );
}

function KnockoutTeamEventsPanel({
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
    team: TeamSummary | null;
    totals: EventStat;
}) {
    return (
        <section className="overflow-hidden rounded-lg border border-slate-200">
            <header className="flex items-center justify-between gap-3 bg-slate-50 px-4 py-3">
                <span className="flex min-w-0 items-center gap-3">
                    {team && <TeamAvatar team={team} size="sm" variant="light" />}
                    <span className="truncate text-sm font-black text-slate-950">{team?.name ?? 'A definir'}</span>
                </span>
                <span className="text-xs font-black uppercase text-slate-500">{totals.goals}/{expectedGoals} gols</span>
            </header>
            <div className="divide-y divide-slate-100">
                {players.map((player) => (
                    <div key={player.id} className="grid grid-cols-[minmax(0,1fr)_72px_72px] items-center gap-3 px-4 py-3">
                        <div className="min-w-0">
                            <span className="block truncate text-sm font-bold text-slate-950">{player.name}</span>
                            <span className="text-xs font-semibold text-slate-500">{player.position ?? 'Jogador'}</span>
                        </div>
                        <KnockoutSmallStatInput label="Gol" value={stats[player.id]?.goals ?? 0} onChange={(value) => onChange(player.id, 'goals', value)} />
                        <KnockoutSmallStatInput label="Ast" value={stats[player.id]?.assists ?? 0} onChange={(value) => onChange(player.id, 'assists', value)} />
                    </div>
                ))}
            </div>
        </section>
    );
}

function KnockoutSmallStatInput({ label, onChange, value }: { label: string; onChange: (value: string) => void; value: number }) {
    return (
        <label className="block">
            <span className="mb-1 block text-center text-[10px] font-black uppercase text-slate-400">{label}</span>
            <input
                className="h-9 w-full rounded-md border border-slate-300 bg-white text-center text-sm font-black text-slate-950 outline-none transition focus:border-emerald-500"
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

function ChampionCelebration({ celebration }: { celebration: { signature: string; team: TeamSummary } | null }) {
    const particles = Array.from({ length: 34 }, (_, index) => ({
        id: index,
        delay: (index % 10) * 0.08,
        left: `${4 + ((index * 13) % 92)}%`,
        rotate: (index % 2 === 0 ? 1 : -1) * (80 + index * 7),
        size: 7 + (index % 5) * 3,
    }));

    return (
        <AnimatePresence>
            {celebration && (
                <motion.div
                    animate={{ opacity: 1 }}
                    className="pointer-events-none fixed inset-0 z-[120] overflow-hidden"
                    exit={{ opacity: 0 }}
                    initial={{ opacity: 0 }}
                    key={celebration.signature}
                >
                    <div className="absolute inset-0 bg-slate-950/35 backdrop-blur-[1px]" />
                    {particles.map((particle) => (
                        <motion.span
                            animate={{
                                opacity: [0, 1, 1, 0],
                                rotate: particle.rotate,
                                y: ['-12vh', '105vh'],
                            }}
                            className="absolute top-0 rounded-[2px]"
                            initial={{ opacity: 0, y: '-12vh' }}
                            key={particle.id}
                            style={{
                                backgroundColor: ['#22c55e', '#f59e0b', '#38bdf8', '#f43f5e', '#facc15'][particle.id % 5],
                                height: particle.size * 1.8,
                                left: particle.left,
                                width: particle.size,
                            }}
                            transition={{ delay: particle.delay, duration: 3.6 + (particle.id % 4) * 0.24, ease: 'easeOut' }}
                        />
                    ))}
                    <motion.div
                        animate={{ opacity: 1, scale: 1, y: 0 }}
                        className="absolute left-1/2 top-1/2 w-[min(92vw,520px)] -translate-x-1/2 -translate-y-1/2 rounded-lg border border-amber-300/70 bg-slate-950/92 p-7 text-center shadow-2xl shadow-amber-500/20"
                        exit={{ opacity: 0, scale: 0.96, y: 18 }}
                        initial={{ opacity: 0, scale: 0.88, y: 26 }}
                        transition={{ duration: 0.55, ease: 'easeOut' }}
                    >
                        <motion.div
                            animate={{ rotate: [0, -4, 4, 0], scale: [1, 1.08, 1] }}
                            className="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-full border border-amber-300/60 bg-amber-400/15"
                            transition={{ duration: 1.1, repeat: 3 }}
                        >
                            <Trophy className="h-10 w-10 text-amber-300" />
                        </motion.div>
                        <p className="text-xs font-black uppercase tracking-[0.24em] text-emerald-300">Campeao definido</p>
                        <h2 className="mt-3 text-3xl font-black text-white">{celebration.team.flag} {celebration.team.name}</h2>
                        <p className="mt-3 text-sm font-bold text-white/70">Festa na Arena ABS. A chave tem dono.</p>
                    </motion.div>
                </motion.div>
            )}
        </AnimatePresence>
    );
}

function winnerTeam(match?: BracketMatch): TeamSummary | null {
    const side = winnerSide(match);

    if (!match || !side) {
        return null;
    }

    return side === 'home' ? match.home : match.away;
}

function winnerSide(match?: BracketMatch): 'home' | 'away' | null {
    if (!match || match.status !== 'finished' || match.home_score === null || match.away_score === null) {
        return null;
    }

    if (match.home_score === match.away_score) {
        if (match.home_penalty_score === null || match.away_penalty_score === null || match.home_penalty_score === match.away_penalty_score) {
            return null;
        }

        return match.home_penalty_score > match.away_penalty_score ? 'home' : 'away';
    }

    return match.home_score > match.away_score ? 'home' : 'away';
}

function PenaltyScoreFields({
    awayPenaltyScore,
    compact = false,
    homePenaltyScore,
    locked,
    setAwayPenaltyScore,
    setHomePenaltyScore,
}: {
    awayPenaltyScore: number | string;
    compact?: boolean;
    homePenaltyScore: number | string;
    locked: boolean;
    setAwayPenaltyScore: (value: string) => void;
    setHomePenaltyScore: (value: string) => void;
}) {
    const gridTemplateColumns = compact ? '54px 18px 54px' : '72px 22px 72px';

    return (
        <div className={`${compact ? 'mt-2' : 'mt-3'} rounded-md border bg-amber-50 p-2`} style={{ backgroundColor: '#fffbeb', borderColor: '#fcd34d' }}>
            <div className="mb-2 text-center text-[10px] font-black uppercase" style={{ color: '#92400e' }}>Penaltis</div>
            <div className="grid items-center justify-center gap-2" style={{ gridTemplateColumns }}>
                <input
                    className={`${compact ? 'h-8' : 'h-9'} min-w-0 w-full rounded-md border bg-white text-center text-xs font-black outline-none focus:border-amber-500 disabled:bg-slate-100 disabled:text-slate-400`}
                    disabled={locked}
                    min={0}
                    onChange={(event) => setHomePenaltyScore(event.target.value)}
                    style={{ borderColor: '#fbbf24', color: '#78350f' }}
                    type="number"
                    value={homePenaltyScore}
                />
                <span className="text-center text-[10px] font-black" style={{ color: '#92400e' }}>x</span>
                <input
                    className={`${compact ? 'h-8' : 'h-9'} min-w-0 w-full rounded-md border bg-white text-center text-xs font-black outline-none focus:border-amber-500 disabled:bg-slate-100 disabled:text-slate-400`}
                    disabled={locked}
                    min={0}
                    onChange={(event) => setAwayPenaltyScore(event.target.value)}
                    style={{ borderColor: '#fbbf24', color: '#78350f' }}
                    type="number"
                    value={awayPenaltyScore}
                />
            </div>
        </div>
    );
}

function shouldShowPenaltyFields(
    homeScore: number | string,
    awayScore: number | string,
    homePenaltyScore: number | string,
    awayPenaltyScore: number | string,
) {
    return homePenaltyScore !== ''
        || awayPenaltyScore !== ''
        || (homeScore !== '' && awayScore !== '' && Number(homeScore) === Number(awayScore));
}

function formatDate(value?: string | null) {
    if (!value) {
        return 'A definir';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        month: '2-digit',
    }).format(new Date(value));
}
