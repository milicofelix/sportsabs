import { Head, Link } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, Clock3, Trophy } from 'lucide-react';
import { AppShell } from '../Components/AppShell';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { MatchSummary, TeamSummary } from '../types';

type CompetitionFilter = {
    name: string;
    slug: string;
    matches_count: number;
};

type MatchWithCompetition = MatchSummary & {
    competition: Pick<CompetitionFilter, 'name' | 'slug'>;
};

type Props = {
    filters: {
        competition?: string;
        status?: string;
    };
    competitions: CompetitionFilter[];
    matches: MatchWithCompetition[];
};

const statusFilters = [
    { label: 'Todos', value: '' },
    { label: 'Proximos', value: 'scheduled' },
    { label: 'Encerrados', value: 'finished' },
];

export default function Matches({ filters, competitions, matches }: Props) {
    const scheduledCount = matches.filter((match) => match.status === 'scheduled').length;
    const finishedCount = matches.filter((match) => match.status === 'finished').length;
    const groupedMatches = groupByDate(matches);

    return (
        <AppShell competitionName="Jogos">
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

            <section className="mb-6 grid gap-4 xl:grid-cols-[1fr_auto]">
                <div className="flex gap-3 overflow-x-auto pb-1">
                    <FilterLink active={!filters.competition} href={filterHref({ ...filters, competition: '' })}>
                        Todas competicoes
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
                                        <MatchListRow key={match.slug} match={match} />
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                ) : (
                    <p className="p-6 text-sm font-semibold text-white/58">Nenhum jogo encontrado para os filtros selecionados.</p>
                )}
            </section>
        </AppShell>
    );
}

function MatchListRow({ match }: { match: MatchWithCompetition }) {
    const isFinished = match.status === 'finished';

    return (
        <Link
            href={`/jogos/${match.slug}`}
            className="grid grid-cols-[130px_1fr_auto_1fr_170px] items-center gap-4 px-5 py-4 text-sm text-white transition hover:bg-white/5 max-lg:grid-cols-[1fr_auto_1fr] max-lg:[&_.match-meta]:hidden"
        >
            <div className="match-meta text-white/54">
                <span>{formatTime(match.starts_at)}</span>
            </div>
            <TeamInline team={match.home_team} align="right" />
            <span className={`min-w-20 rounded-md px-3 py-2 text-center font-black ${isFinished ? 'bg-[#29c65f]/62' : 'bg-white/8 text-white/62'}`}>
                {isFinished ? `${match.home_score} - ${match.away_score}` : 'x'}
            </span>
            <TeamInline team={match.away_team} />
            <div className="match-meta text-right">
                <span className="block font-semibold text-white/72">{match.competition.name}</span>
                {match.venue && <span className="mt-1 block text-xs text-white/42">{match.venue}</span>}
            </div>
        </Link>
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

function filterHref(filters: { competition?: string; status?: string }) {
    const params = new URLSearchParams();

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
