import { Head, Link } from '@inertiajs/react';
import { BarChart3, ShieldAlert, Sparkles, Trophy } from 'lucide-react';
import { AppShell } from '../Components/AppShell';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { CardLeader, TeamSummary, TopAssistant, TopScorer } from '../types';

type CompetitionFilter = {
    name: string;
    slug: string;
    country?: string | null;
    matches_count: number;
};

type SportsEventFilter = {
    name: string;
    slug: string;
    sport: string;
    competitions_count: number;
};

type CompetitionSummary = Pick<CompetitionFilter, 'name' | 'slug'>;
type ScorerRow = TopScorer & { competition?: CompetitionSummary | null };
type AssistantRow = TopAssistant & { competition?: CompetitionSummary | null };
type CardRow = CardLeader & { competition?: CompetitionSummary | null };

type Props = {
    filters: {
        event?: string;
        competition?: string;
    };
    competition?: CompetitionFilter | null;
    events: SportsEventFilter[];
    competitions: CompetitionFilter[];
    topScorers: ScorerRow[];
    topAssists: AssistantRow[];
    cards: CardRow[];
};

export default function Statistics({ competition, filters, events, competitions, topScorers, topAssists, cards }: Props) {
    return (
        <AppShell competitionCountry={competition?.country} competitionName="Estatisticas">
            <Head title="Estatisticas" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">Central estatistica</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Rankings da temporada</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Compare artilharia, assistencias e disciplina por competicao ou no agregado geral.
                        </p>
                    </div>
                    <div className="grid grid-cols-3 gap-3 max-sm:grid-cols-1">
                        <Metric icon={Trophy} label="Gols" value={sum(topScorers, 'goals')} />
                        <Metric icon={Sparkles} label="Assist." value={sum(topAssists, 'assists')} />
                        <Metric icon={ShieldAlert} label="Cartoes" value={sum(cards, 'total')} />
                    </div>
                </div>
            </section>

            <section className="mb-6 flex gap-3 overflow-x-auto pb-1">
                {events.map((event) => (
                    <FilterLink key={event.slug} active={filters.event === event.slug} href={`/estatisticas?event=${event.slug}`}>
                        {event.name}
                    </FilterLink>
                ))}
            </section>

            <section className="mb-6 flex gap-3 overflow-x-auto pb-1">
                <FilterLink active={!filters.competition} href={`/estatisticas?event=${filters.event ?? ''}`}>
                    Todas edicoes
                </FilterLink>
                {competitions.map((competition) => (
                    <FilterLink
                        key={competition.slug}
                        active={filters.competition === competition.slug}
                        href={`/estatisticas?event=${filters.event ?? ''}&competition=${competition.slug}`}
                    >
                        {competition.name}
                    </FilterLink>
                ))}
            </section>

            <section className="grid gap-6 xl:grid-cols-3">
                <RankingTable
                    id="artilharia"
                    title="Artilharia"
                    icon={Trophy}
                    rows={topScorers.map((row) => ({
                        key: `${row.player_name}-${row.team?.slug}`,
                        player: row.player_name,
                        team: row.team,
                        competition: row.competition,
                        value: row.goals,
                        label: 'gols',
                    }))}
                />
                <RankingTable
                    id="assistencias"
                    title="Assistencias"
                    icon={Sparkles}
                    rows={topAssists.map((row) => ({
                        key: `${row.player_name}-${row.team?.slug}`,
                        player: row.player_name,
                        team: row.team,
                        competition: row.competition,
                        value: row.assists,
                        label: 'assist.',
                    }))}
                />
                <RankingTable
                    id="disciplina"
                    title="Disciplina"
                    icon={ShieldAlert}
                    rows={cards.map((row) => ({
                        key: `${row.player_name}-${row.team?.slug}`,
                        player: row.player_name,
                        team: row.team,
                        competition: row.competition,
                        value: row.total,
                        label: `${row.yellow_cards}A / ${row.red_cards}V`,
                    }))}
                />
            </section>
        </AppShell>
    );
}

function RankingTable({
    id,
    title,
    icon: Icon,
    rows,
}: {
    id: string;
    title: string;
    icon: typeof Trophy;
    rows: Array<{
        key: string;
        player: string;
        team: TeamSummary | null;
        competition?: CompetitionSummary | null;
        value: number;
        label: string;
    }>;
}) {
    return (
        <section id={id} className="scroll-mt-28 overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
            <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                <Icon className="h-5 w-5 text-[#29c65f]" />
                <h2 className="text-base font-black text-white">{title}</h2>
            </header>

            <div className="divide-y divide-white/8">
                {rows.length ? rows.map((row, index) => (
                    <div key={row.key} className="grid grid-cols-[32px_44px_1fr_auto] items-center gap-3 px-5 py-4 text-sm text-white">
                        <span className="font-black text-white/48">{index + 1}</span>
                        {row.team ? (
                            <TeamAvatar team={row.team} size="sm" />
                        ) : (
                            <span className="grid h-9 w-9 place-items-center rounded-md bg-white/10 text-xs font-black">?</span>
                        )}
                        <span className="min-w-0">
                            <span className="block truncate font-black">{row.player}</span>
                            <span className="mt-1 block truncate text-xs font-semibold text-white/48">
                                {row.team?.name ?? 'Sem time'} · {row.competition?.name ?? 'Geral'}
                            </span>
                        </span>
                        <span className="text-right">
                            <strong className="block text-xl">{row.value}</strong>
                            <span className="text-xs font-bold uppercase text-white/42">{row.label}</span>
                        </span>
                    </div>
                )) : (
                    <p className="p-6 text-sm font-semibold text-white/58">Sem dados para este ranking.</p>
                )}
            </div>
        </section>
    );
}

function Metric({ icon: Icon, label, value }: { icon: typeof BarChart3; label: string; value: number }) {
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

function sum<T extends Record<string, unknown>>(rows: T[], key: keyof T) {
    return rows.reduce((total, row) => total + Number(row[key] ?? 0), 0);
}
