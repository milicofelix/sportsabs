import { Head, Link } from '@inertiajs/react';
import { Brain, CalendarDays, ChevronRight, Sparkles, TrendingUp, Trophy, type LucideIcon } from 'lucide-react';
import { AppShell } from '../Components/AppShell';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { StandingRow, TeamSummary } from '../types';

type CompetitionSummary = {
    name: string;
    slug: string;
    season?: string | null;
    country?: string | null;
    teams_count?: number;
    matches_count?: number;
};

type GroupTeamStatus = {
    team: TeamSummary;
    points: number;
    goal_difference: number;
    max_points: number;
    status: string;
    qualification_status?: string;
};

type RemainingMatch = {
    slug: string;
    starts_at?: string | null;
    home_team: TeamSummary;
    away_team: TeamSummary;
};

type GroupAnalysis = {
    group: string;
    headline: string;
    summary: string;
    tone: 'disputa' | 'definindo' | 'aberto' | string;
    standings: StandingRow[];
    teams: GroupTeamStatus[];
    remaining_matches: RemainingMatch[];
    insights: string[];
};

type Props = {
    filters: {
        competition: string;
        group?: string | null;
    };
    competition: CompetitionSummary;
    competitions: CompetitionSummary[];
    groups: GroupAnalysis[];
};

const toneStyles: Record<string, { label: string; className: string }> = {
    confirmado: { label: 'Líder confirmado', className: 'border-[#29c65f]/35 bg-[#29c65f]/12 text-[#a7f8bf]' },
    disputa: { label: 'Disputa intensa', className: 'border-amber-300/30 bg-amber-400/10 text-amber-100' },
    definindo: { label: 'Cenário afunilando', className: 'border-emerald-300/30 bg-emerald-400/10 text-emerald-100' },
    aberto: { label: 'Aberto', className: 'border-sky-300/30 bg-sky-400/10 text-sky-100' },
};

export default function GroupAnalyses({ competition, competitions, filters, groups }: Props) {
    const hotGroups = groups.filter((group) => group.tone === 'disputa').length;
    const activeGroup = groups.find((group) => group.group === filters.group) ?? groups[0];

    return (
        <AppShell competitionCountry={competition.country} competitionName="Analises IA">
            <Head title="Analises IA" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">{competition.name}</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Analises dos grupos</h1>
                        <p className="mt-3 max-w-3xl text-sm font-medium leading-6 text-white/62">
                            Leitura automatica da classificacao, cenarios de disputa e jogos que ainda podem mudar cada grupo.
                        </p>
                    </div>
                    <div className="grid grid-cols-3 gap-3 max-sm:grid-cols-1">
                        <Metric icon={Brain} label="Grupos" value={groups.length} />
                        <Metric icon={TrendingUp} label="Em disputa" value={hotGroups} />
                        <Metric icon={Trophy} label="Times" value={groups.reduce((total, group) => total + group.teams.length, 0)} />
                    </div>
                </div>
            </section>

            <section className="mb-6 flex gap-3 overflow-x-auto pb-1">
                {competitions.map((item) => (
                    <Link
                        key={item.slug}
                        className={`whitespace-nowrap rounded-md border px-4 py-2 text-sm font-black transition ${
                            filters.competition === item.slug
                                ? 'border-[#29c65f]/60 bg-[#29c65f]/15 text-[#29c65f]'
                                : 'border-white/10 bg-white/5 text-white/62 hover:text-white'
                        }`}
                        href={`/analises?competition=${item.slug}`}
                    >
                        {item.name}
                    </Link>
                ))}
            </section>

            <section className="mb-6 overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 p-3 shadow-2xl shadow-black/10">
                <div className="flex gap-2 overflow-x-auto pb-1">
                    {groups.map((group) => (
                        <Link
                            key={group.group}
                            className={`whitespace-nowrap rounded-md border px-4 py-2 text-sm font-black transition ${
                                activeGroup?.group === group.group
                                    ? 'border-[#29c65f]/60 bg-[#29c65f] text-white shadow-lg shadow-[#29c65f]/15'
                                    : 'border-white/10 bg-white/5 text-white/62 hover:text-white'
                            }`}
                            href={`/analises?competition=${competition.slug}&group=${encodeURIComponent(group.group)}`}
                        >
                            {group.group}
                        </Link>
                    ))}
                </div>
            </section>

            <section>
                {activeGroup ? (
                    <GroupAnalysisCard competitionSlug={competition.slug} group={activeGroup} />
                ) : (
                    <div className="rounded-lg border border-white/10 bg-[#111a24]/82 p-8 text-center text-white/62">
                        Nenhum grupo encontrado para esta competicao.
                    </div>
                )}
            </section>
        </AppShell>
    );
}

function GroupAnalysisCard({ competitionSlug, group }: { competitionSlug: string; group: GroupAnalysis }) {
    const tone = toneStyles[group.tone] ?? toneStyles.aberto;

    return (
        <article className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
            <header className="border-b border-white/9 p-5">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-3">
                            <span className="grid h-10 w-10 place-items-center rounded-md bg-[#29c65f]/15 text-[#29c65f]">
                                <Sparkles className="h-5 w-5" />
                            </span>
                            <div>
                                <p className="text-xs font-black uppercase text-white/48">{group.group}</p>
                                <h2 className="mt-1 text-xl font-black text-white">{group.headline}</h2>
                            </div>
                        </div>
                    </div>
                    <span className={`rounded-md border px-3 py-2 text-xs font-black uppercase ${tone.className}`}>{tone.label}</span>
                </div>
                <p className="mt-5 max-w-5xl text-sm font-medium leading-7 text-white/72">{group.summary}</p>
            </header>

            <div className="grid gap-0 xl:grid-cols-[1.15fr_0.85fr]">
                <div className="border-b border-white/9 p-5 xl:border-b-0 xl:border-r">
                    <div className="mb-4 flex items-center gap-2 text-sm font-black text-white">
                        <Trophy className="h-4 w-4 text-[#29c65f]" />
                        Classificacao analisada
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[680px] text-sm text-white">
                            <thead className="text-xs font-black uppercase text-white/46">
                                <tr>
                                    <th className="py-3 text-left">#</th>
                                    <th className="py-3 text-left">Time</th>
                                    <th className="py-3 text-left">Status</th>
                                    <th className="py-3 text-center">J</th>
                                    <th className="py-3 text-center">M</th>
                                    <th className="py-3 text-center">S</th>
                                    <th className="py-3 text-center">DG</th>
                                    <th className="py-3 text-center">Pts</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-white/8">
                                {group.standings.map((row) => (
                                    <tr key={row.team.slug} className={analysisRowBackground(row.qualification_status)}>
                                        <td className="py-3 pr-3 font-black text-white/62">{row.position}</td>
                                        <td className="py-3">
                                            <Link className="flex items-center gap-3 font-black hover:text-[#29c65f]" href={`/times/${row.team.slug}?competition=${competitionSlug}`}>
                                                <TeamAvatar team={row.team} />
                                                {row.team.name}
                                            </Link>
                                        </td>
                                        <td className="py-3">
                                            <span className={`inline-flex min-w-28 justify-center rounded-md border px-2.5 py-1.5 text-[11px] font-black uppercase ${statusBadgeClass(row.qualification_status)}`}>
                                                {row.qualification_label ?? 'A definir'}
                                            </span>
                                        </td>
                                        <td className="py-3 text-center">{row.played}</td>
                                        <td className="py-3 text-center">{row.goals_for}</td>
                                        <td className="py-3 text-center">{row.goals_against}</td>
                                        <td className="py-3 text-center">{formatGoalDiff(row.goal_difference)}</td>
                                        <td className="py-3 text-center text-lg font-black text-[#29c65f]">{row.points}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside className="space-y-5 p-5">
                    <section>
                        <h3 className="mb-3 text-sm font-black uppercase text-white/52">Status dos times</h3>
                        <div className="grid gap-2">
                            {group.teams.map((team) => (
                                <TeamStatus key={team.team.slug} team={team} />
                            ))}
                        </div>
                    </section>

                    <section>
                        <h3 className="mb-3 text-sm font-black uppercase text-white/52">Pontos-chave</h3>
                        <div className="space-y-2">
                            {group.insights.map((insight) => (
                                <p key={insight} className="rounded-md border border-white/10 bg-white/5 p-3 text-sm font-semibold leading-6 text-white/70">
                                    {insight}
                                </p>
                            ))}
                        </div>
                    </section>

                    <section>
                        <h3 className="mb-3 text-sm font-black uppercase text-white/52">Proximos jogos</h3>
                        <div className="space-y-2">
                            {group.remaining_matches.length ? group.remaining_matches.map((match) => (
                                <Link
                                    key={match.slug}
                                    className="grid grid-cols-[1fr_auto_1fr_auto] items-center gap-3 rounded-md border border-white/10 bg-white/5 p-3 text-sm font-bold text-white transition hover:border-[#29c65f]/45"
                                    href={`/jogos/${match.slug}`}
                                >
                                    <span className="truncate text-right">{match.home_team.name}</span>
                                    <span className="text-white/44">x</span>
                                    <span className="truncate">{match.away_team.name}</span>
                                    <ChevronRight className="h-4 w-4 text-white/42" />
                                    <span className="col-span-4 flex items-center gap-2 text-xs font-semibold text-white/44">
                                        <CalendarDays className="h-3.5 w-3.5" />
                                        {formatDate(match.starts_at)}
                                    </span>
                                </Link>
                            )) : (
                                <p className="rounded-md border border-white/10 bg-white/5 p-3 text-sm font-semibold text-white/58">Sem jogos pendentes no grupo.</p>
                            )}
                        </div>
                    </section>
                </aside>
            </div>
        </article>
    );
}

function TeamStatus({ team }: { team: GroupTeamStatus }) {
    const statusClass = statusBadgeClass(team.qualification_status, team.status);

    return (
        <div className="flex items-center justify-between gap-3 rounded-md border border-white/10 bg-[#0d1720] p-3">
            <div className="flex min-w-0 items-center gap-3">
                <TeamAvatar team={team.team} />
                <div className="min-w-0">
                    <p className="truncate text-sm font-black text-white">{team.team.name}</p>
                    <p className="mt-1 text-xs font-semibold text-white/45">Max: {team.max_points} pts · DG {formatGoalDiff(team.goal_difference)}</p>
                </div>
            </div>
            <span className={`whitespace-nowrap rounded-md border px-2.5 py-1.5 text-[11px] font-black uppercase ${statusClass}`}>{team.status}</span>
        </div>
    );
}

function statusBadgeClass(status?: string, label?: string) {
    if (status === 'direct' || label === '1º confirmado') {
        return 'border-[#29c65f]/35 bg-[#29c65f]/12 text-[#a7f8bf]';
    }

    if (status === 'third_qualified') {
        return 'border-cyan-300/30 bg-cyan-400/12 text-cyan-100';
    }

    if (status === 'eliminated') {
        return 'border-red-300/25 bg-red-400/10 text-red-100';
    }

    return 'border-amber-300/25 bg-amber-400/10 text-amber-100';
}

function analysisRowBackground(status?: string) {
    if (status === 'direct') {
        return 'bg-[#29c65f]/[0.045]';
    }

    if (status === 'third_qualified') {
        return 'bg-cyan-400/[0.045]';
    }

    if (status === 'eliminated') {
        return 'bg-red-500/[0.04]';
    }

    return '';
}

function Metric({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: number }) {
    return (
        <div className="min-w-32 rounded-md border border-white/10 bg-white/5 p-4 text-white">
            <Icon className="mb-3 h-5 w-5 text-[#29c65f]" />
            <span className="block text-2xl font-black">{value}</span>
            <span className="mt-1 block text-xs font-bold uppercase text-white/50">{label}</span>
        </div>
    );
}

function formatGoalDiff(value: number) {
    return value > 0 ? `+${value}` : value;
}

function formatDate(value?: string | null) {
    if (!value) {
        return 'Data a definir';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        month: '2-digit',
    }).format(new Date(value));
}
