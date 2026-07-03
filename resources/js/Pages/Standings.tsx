import { Head, Link } from '@inertiajs/react';
import { Medal, Table2, Trophy, Users, type LucideIcon } from 'lucide-react';
import { AppShell } from '../Components/AppShell';
import { FavoriteTeamButton } from '../Components/FavoriteTeamButton';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { StandingRow } from '../types';

type CompetitionSummary = {
    name: string;
    slug: string;
    season?: string | null;
    country?: string | null;
    teams_count?: number;
    matches_count?: number;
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
        competition: string;
    };
    competition?: CompetitionSummary | null;
    events: SportsEventFilter[];
    competitions: CompetitionSummary[];
    standings: Record<string, StandingRow[]>;
};

export default function Standings({ filters, competition, events, competitions, standings }: Props) {
    const groups = Object.entries(standings);
    const totalTeams = groups.reduce((total, [, rows]) => total + rows.length, 0);
    const leader = groups[0]?.[1]?.[0]?.team.name ?? 'A definir';

    return (
        <AppShell competitionCountry={competition?.country} competitionName="Classificacao">
            <Head title="Classificacao" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">{competition?.name ?? 'Evento sem registros'}</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Tabela de classificacao</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Acompanhe pontos, saldo, gols e campanha completa por grupo ou competicao.
                        </p>
                    </div>
                    <div className="grid grid-cols-3 gap-3 max-sm:grid-cols-1">
                        <Metric icon={Trophy} label="Lider" value={leader} />
                        <Metric icon={Users} label="Times" value={totalTeams} />
                        <Metric icon={Table2} label="Grupos" value={groups.length} />
                    </div>
                </div>
            </section>

            <section className="mb-6 flex gap-3 overflow-x-auto pb-1">
                {events.map((event) => (
                    <FilterLink key={event.slug} active={filters.event === event.slug} href={`/classificacao?event=${event.slug}`}>
                        {event.name}
                    </FilterLink>
                ))}
            </section>

            <section className="mb-6 flex gap-3 overflow-x-auto pb-1">
                {competitions.map((item) => (
                    <FilterLink
                        key={item.slug}
                        active={filters.competition === item.slug}
                        href={`/classificacao?event=${filters.event ?? ''}&competition=${item.slug}`}
                    >
                        {item.name}
                    </FilterLink>
                ))}
            </section>

            {groups.length > 0 && competition ? (
                <section className="grid gap-6">
                    {groups.map(([groupName, rows]) => (
                        <StandingsTable key={groupName} competitionSlug={competition.slug} groupName={groupName} rows={rows} />
                    ))}
                </section>
            ) : (
                <EmptyState title="Nenhuma classificacao encontrada" description="Este evento ainda nao possui competicoes ou tabelas cadastradas." />
            )}
        </AppShell>
    );
}

function StandingsTable({ competitionSlug, groupName, rows }: { competitionSlug: string; groupName: string; rows: StandingRow[] }) {
    return (
        <section className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
            <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                <Medal className="h-5 w-5 text-[#29c65f]" />
                <h2 className="text-base font-black text-white">{groupName}</h2>
            </header>

            <div className="overflow-x-auto">
                <table className="w-full min-w-[820px] text-sm text-white">
                    <thead className="bg-[#0b131c] text-xs font-black uppercase text-white/58">
                        <tr>
                            <th className="w-16 px-5 py-4 text-left">#</th>
                            <th className="px-4 py-4 text-left">Time</th>
                            <th className="px-4 py-4 text-left">Status</th>
                            <th className="px-4 py-4 text-center">J</th>
                            <th className="px-4 py-4 text-center">C</th>
                            <th className="px-4 py-4 text-center">E</th>
                            <th className="px-4 py-4 text-center">D</th>
                            <th className="px-4 py-4 text-center">M</th>
                            <th className="px-4 py-4 text-center">S</th>
                            <th className="px-4 py-4 text-center">DG</th>
                            <th className="px-4 py-4 text-center">PCE</th>
                            <th className="px-5 py-4 text-center">Pts</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row) => (
                            <tr key={row.team.slug} className={`border-t border-white/8 ${rowBackground(row)}`}>
                                <td className={`border-l-2 px-5 py-4 font-black text-white/70 ${rowBorder(row)}`}>{row.position}</td>
                                <td className="px-4 py-4">
                                    <div className="flex items-center gap-3">
                                        <FavoriteTeamButton teamSlug={row.team.slug} variant="icon" />
                                        <Link href={`/times/${row.team.slug}?competition=${competitionSlug}`} className="flex items-center gap-3 font-black hover:text-[#29c65f]">
                                            <TeamAvatar team={row.team} />
                                            {row.team.name}
                                        </Link>
                                    </div>
                                </td>
                                <td className="px-4 py-4">
                                    <QualificationBadge row={row} />
                                </td>
                                <td className="px-4 py-4 text-center">{row.played}</td>
                                <td className="px-4 py-4 text-center">{row.wins}</td>
                                <td className="px-4 py-4 text-center">{row.draws}</td>
                                <td className="px-4 py-4 text-center">{row.losses}</td>
                                <td className="px-4 py-4 text-center">{row.goals_for}</td>
                                <td className="px-4 py-4 text-center">{row.goals_against}</td>
                                <td className="px-4 py-4 text-center">{formatGoalDiff(row.goal_difference)}</td>
                                <td className="px-4 py-4 text-center">{row.fair_play_points ?? '-'}</td>
                                <td className="px-5 py-4 text-center text-lg font-black text-[#29c65f]">{row.points}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

function QualificationBadge({ row }: { row: StandingRow }) {
    const className = badgeClass(row.qualification_status);

    return (
        <span className={`inline-flex min-w-28 justify-center rounded-md border px-2.5 py-1.5 text-[11px] font-black uppercase ${className}`}>
            {row.qualification_label ?? 'A definir'}
        </span>
    );
}

function badgeClass(status?: string) {
    if (status === 'direct') {
        return 'border-[#29c65f]/35 bg-[#29c65f]/14 text-[#a7f8bf]';
    }

    if (status === 'third_qualified') {
        return 'border-cyan-300/30 bg-cyan-400/12 text-cyan-100';
    }

    if (status === 'eliminated') {
        return 'border-red-300/30 bg-red-500/12 text-red-100';
    }

    return 'border-amber-300/30 bg-amber-400/10 text-amber-100';
}

function rowBackground(row: StandingRow) {
    if (row.qualification_status === 'direct') {
        return 'bg-[#29c65f]/[0.045]';
    }

    if (row.qualification_status === 'third_qualified') {
        return 'bg-cyan-400/[0.045]';
    }

    if (row.qualification_status === 'eliminated') {
        return 'bg-red-500/[0.04]';
    }

    return '';
}

function rowBorder(row: StandingRow) {
    if (row.qualification_status === 'direct') {
        return 'border-l-[#29c65f]';
    }

    if (row.qualification_status === 'third_qualified') {
        return 'border-l-cyan-300';
    }

    if (row.qualification_status === 'eliminated') {
        return 'border-l-red-400';
    }

    return 'border-l-amber-300';
}

function Metric({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: string | number }) {
    return (
        <div className="min-w-32 rounded-md border border-white/10 bg-white/5 p-4 text-white">
            <Icon className="mb-3 h-5 w-5 text-[#29c65f]" />
            <span className="block max-w-36 truncate text-2xl font-black">{value}</span>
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

function EmptyState({ description, title }: { description: string; title: string }) {
    return (
        <section className="rounded-lg border border-white/10 bg-[#111a24]/82 p-8 text-center shadow-2xl shadow-black/10">
            <h2 className="text-xl font-black text-white">{title}</h2>
            <p className="mt-2 text-sm font-semibold text-white/58">{description}</p>
        </section>
    );
}

function formatGoalDiff(value: number) {
    return value > 0 ? `+${value}` : value;
}
