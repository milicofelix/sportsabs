import { Head, Link } from '@inertiajs/react';
import { motion } from 'motion/react';
import { ChevronDown, ChevronRight } from 'lucide-react';
import { useMemo, useState } from 'react';
import { AppShell } from '../Components/AppShell';
import { FavoriteTeamButton } from '../Components/FavoriteTeamButton';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { CardLeader, MatchSummary, StandingRow, TeamSummary, TopAssistant, TopScorer } from '../types';

type Props = {
    competition: {
        name: string;
        slug: string;
        season?: string | null;
        country?: string | null;
        teams_count: number;
        matches_count: number;
    };
    competitions: Array<{
        name: string;
        slug: string;
        season?: string | null;
        country?: string | null;
        teams_count: number;
        matches_count: number;
    }>;
    standings: Record<string, StandingRow[]>;
    upcomingMatches: MatchSummary[];
    recentMatches: MatchSummary[];
    topScorers: TopScorer[];
    topAssists: TopAssistant[];
    cards: CardLeader[];
};

const newsItems = [
    {
        title: 'Brasil estreia com vitoria na Copa do Mundo 2026',
        time: 'Ha 2 horas',
        image: '🏆',
        tone: 'from-[#9f6122] to-[#25150b]',
    },
    {
        title: 'Mbappe brilha e Franca garante mais 3 pontos',
        time: 'Ha 4 horas',
        image: '⚡',
        tone: 'from-[#1c4972] to-[#071018]',
    },
    {
        title: 'Confira os melhores momentos do dia',
        time: 'Ha 6 horas',
        image: '🏟️',
        tone: 'from-[#45613b] to-[#111a24]',
    },
];

export default function Dashboard({ competition, competitions, standings, upcomingMatches, recentMatches, topScorers, topAssists, cards }: Props) {
    const groupNames = useMemo(() => Object.keys(standings), [standings]);
    const [selectedGroup, setSelectedGroup] = useState(groupNames[0] ?? 'Grupo A');
    const activeGroup = standings[selectedGroup] ? selectedGroup : (groupNames[0] ?? 'Grupo A');
    const rows = standings[activeGroup] ?? [];
    const competitionQuery = `competition=${encodeURIComponent(competition.slug)}`;

    return (
        <AppShell competitionCountry={competition.country} competitionName={competition.name}>
            <Head title={competition.name} />

            <CompetitionSwitcher activeSlug={competition.slug} competitions={competitions} />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(380px,0.75fr)]">
                <div className="grid gap-6">
                    <section className="grid gap-6 xl:grid-cols-[minmax(0,0.95fr)_minmax(380px,1fr)]">
                        <HeroCard competitionCountry={competition.country} competitionName={competition.name} competitionSlug={competition.slug} />
                        <Panel title="Proximos jogos" action="Ver todos" actionHref={`/jogos?${competitionQuery}&status=scheduled`}>
                            <div className="divide-y divide-white/9">
                                {upcomingMatches.slice(0, 3).map((match) => (
                                    <UpcomingMatch key={match.slug} match={match} />
                                ))}
                            </div>
                        </Panel>
                    </section>

                    <StandingsPanel competitionSlug={competition.slug} groupName={activeGroup} groupNames={groupNames} onGroupChange={setSelectedGroup} rows={rows.slice(0, 4)} />

                    <Panel title="Ultimos resultados" action="Ver todos" actionHref={`/jogos?${competitionQuery}&status=finished`}>
                        <div className="divide-y divide-white/8">
                            {recentMatches.map((match) => (
                                <ResultRow key={match.slug} match={match} />
                            ))}
                        </div>
                    </Panel>
                </div>

                <aside className="grid content-start gap-6">
                    <RankingPanel
                        title="Artilharia"
                        actionHref={`/estatisticas?${competitionQuery}`}
                        rows={topScorers.map((scorer) => ({
                            key: `${scorer.player_name}-${scorer.team?.slug}`,
                            name: scorer.player_name,
                            team: scorer.team,
                            value: scorer.goals,
                        }))}
                    />
                    <RankingPanel
                        title="Assistencias"
                        actionHref={`/estatisticas?${competitionQuery}`}
                        rows={topAssists.map((assistant) => ({
                            key: `${assistant.player_name}-${assistant.team?.slug}`,
                            name: assistant.player_name,
                            team: assistant.team,
                            value: assistant.assists,
                        }))}
                    />
                    <RankingPanel
                        title="Cartoes"
                        actionHref={`/estatisticas?${competitionQuery}`}
                        rows={cards.map((card) => ({
                            key: `${card.player_name}-${card.team?.slug}`,
                            name: card.player_name,
                            team: card.team,
                            value: card.total,
                            meta: `${card.yellow_cards}A / ${card.red_cards}V`,
                        }))}
                    />
                    <NewsPanel />
                </aside>
            </div>
        </AppShell>
    );
}

function CompetitionSwitcher({
    activeSlug,
    competitions,
}: {
    activeSlug: string;
    competitions: Props['competitions'];
}) {
    return (
        <div className="mb-6 flex gap-3 overflow-x-auto pb-1">
            {competitions.map((item) => {
                const isActive = item.slug === activeSlug;

                return (
                    <Link
                        key={item.slug}
                        className={`min-w-64 rounded-lg border px-4 py-3 transition ${
                            isActive
                                ? 'border-[#29c65f]/60 bg-[#29c65f]/15 text-white'
                                : 'border-white/10 bg-white/5 text-white/72 hover:bg-white/8 hover:text-white'
                        }`}
                        href={item.slug === 'copa-do-mundo-2026' ? '/' : `/competicoes/${item.slug}`}
                    >
                        <span className="block text-sm font-black">{item.name}</span>
                        <span className="mt-1 block text-xs font-semibold text-white/50">
                            {item.teams_count} times · {item.matches_count} jogos
                        </span>
                    </Link>
                );
            })}
        </div>
    );
}

function HeroCard({ competitionCountry, competitionName, competitionSlug }: { competitionCountry?: string | null; competitionName: string; competitionSlug: string }) {
    return (
        <motion.div
            animate={{ opacity: 1, y: 0 }}
            className="relative min-h-[316px] overflow-hidden rounded-lg border border-white/10 bg-[#111a24] p-8 shadow-2xl shadow-black/15"
            initial={{ opacity: 0, y: 12 }}
        >
            <div className="absolute inset-0 bg-[radial-gradient(circle_at_78%_42%,rgba(246,187,75,0.34),transparent_12rem),linear-gradient(90deg,rgba(12,20,29,0.98)_0%,rgba(12,20,29,0.82)_48%,rgba(12,20,29,0.28)_100%)]" />
            <div className="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-[#244922]/65 to-transparent" />
            <div className="absolute right-10 top-7 hidden text-[13rem] leading-none drop-shadow-2xl md:block" aria-hidden="true">
                🏆
            </div>
            <div className="relative max-w-md">
                <p className="text-xs font-black uppercase text-white">{competitionName}</p>
                <h2 className="mt-6 text-4xl font-black leading-tight text-white">O maior espetaculo do futebol</h2>
                {competitionCountry && <p className="mt-3 text-sm font-black text-[#29c65f]">Sede: {competitionCountry}</p>}
                <p className="mt-5 text-sm font-medium leading-6 text-white/72">
                    Acompanhe todas as emocoes da Copa do Mundo 2026 em tempo real.
                </p>
                <Link className="mt-7 inline-flex h-11 items-center rounded-md border border-white/14 bg-white/8 px-5 text-sm font-black text-white transition hover:bg-white/14" href={`/jogos?competition=${competitionSlug}`}>
                    Ver jogos
                </Link>
            </div>
        </motion.div>
    );
}

function StandingsPanel({
    groupName,
    groupNames,
    competitionSlug,
    onGroupChange,
    rows,
}: {
    competitionSlug: string;
    groupName: string;
    groupNames: string[];
    onGroupChange: (groupName: string) => void;
    rows: StandingRow[];
}) {
    return (
        <Panel
            title="Classificacao - Grupos"
            headerSlot={
                <div className="relative">
                    <select
                        aria-label="Selecionar grupo"
                        className="h-10 appearance-none rounded-md border border-white/12 bg-[#0d1720] pl-4 pr-10 text-sm font-medium text-white/82 outline-none transition hover:border-[#29c65f]/45 focus:border-[#29c65f]/70"
                        onChange={(event) => onGroupChange(event.target.value)}
                        value={groupName}
                    >
                        {groupNames.map((item) => (
                            <option key={item} value={item}>
                                {item}
                            </option>
                        ))}
                    </select>
                    <ChevronDown className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-white/58" />
                </div>
            }
        >
            <div className="overflow-x-auto">
                <table className="w-full min-w-[760px] text-sm">
                    <thead className="bg-[#0b131c] text-xs text-white/72">
                        <tr>
                            <th className="w-14 px-5 py-4 text-left">#</th>
                            <th className="px-4 py-4 text-left">Time</th>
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
                            <tr key={row.team.slug} className="border-t border-white/8 text-white">
                                <td className="border-l-2 border-l-[#29c65f] px-5 py-4">{row.position}</td>
                                <td className="px-4 py-4">
                                    <div className="flex items-center gap-3">
                                        <FavoriteTeamButton teamSlug={row.team.slug} variant="icon" />
                                        <Link href={`/times/${row.team.slug}?competition=${competitionSlug}`} className="flex items-center gap-3 font-semibold hover:text-[#29c65f]">
                                            <TeamAvatar team={row.team} />
                                            {row.team.name}
                                        </Link>
                                    </div>
                                </td>
                                <td className="px-4 py-4 text-center">{row.played}</td>
                                <td className="px-4 py-4 text-center">{row.wins}</td>
                                <td className="px-4 py-4 text-center">{row.draws}</td>
                                <td className="px-4 py-4 text-center">{row.losses}</td>
                                <td className="px-4 py-4 text-center">{row.goals_for}</td>
                                <td className="px-4 py-4 text-center">{row.goals_against}</td>
                                <td className="px-4 py-4 text-center">{formatGoalDiff(row.goal_difference)}</td>
                                <td className="px-4 py-4 text-center">{row.fair_play_points ?? '-'}</td>
                                <td className={`px-5 py-4 text-center font-black ${pointsColor(row.position)}`}>{row.points}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="flex justify-center border-t border-white/8 px-5 py-4">
                <Link className="flex items-center gap-2 text-sm font-medium text-white hover:text-[#29c65f]" href={`/classificacao?competition=${competitionSlug}`}>
                    Ver classificacao completa
                    <ChevronRight className="h-4 w-4" />
                </Link>
            </div>
        </Panel>
    );
}

function UpcomingMatch({ match }: { match: MatchSummary }) {
    return (
        <Link href={`/jogos/${match.slug}`} className="grid grid-cols-[120px_1fr_90px_1fr] items-center gap-3 px-6 py-5 text-sm text-white transition hover:bg-white/5">
            <div className="text-white/74">
                <span className="font-medium">{formatDay(match.starts_at)}</span>
                <span className="mx-2 text-white/35">|</span>
                <span>{formatTime(match.starts_at)}</span>
            </div>
            <TeamInline team={match.home_team} align="right" />
            <div className="text-center text-xs text-white/48">
                <span className="block">{match.home_team.group_name ?? match.away_team.group_name ?? 'Grupo A'}</span>
                <span className="mt-1 block">x</span>
            </div>
            <TeamInline team={match.away_team} />
        </Link>
    );
}

function ResultRow({ match }: { match: MatchSummary }) {
    return (
        <Link href={`/jogos/${match.slug}`} className="grid grid-cols-[130px_1fr_92px_1fr_110px] items-center gap-4 px-5 py-4 text-sm text-white transition hover:bg-white/5 max-lg:grid-cols-[1fr_auto_1fr] max-lg:[&_.result-meta]:hidden max-lg:[&_.result-status]:hidden">
            <div className="result-meta text-white/58">
                <span>{formatDay(match.starts_at)}</span>
                <span className="mx-2">|</span>
                <span>{match.home_team.group_name ?? 'Grupo A'}</span>
            </div>
            <TeamInline team={match.home_team} align="right" />
            <div className="rounded-md bg-[#29c65f]/62 px-4 py-2 text-center text-lg font-black shadow-inner shadow-white/10">
                {match.home_score} - {match.away_score}
            </div>
            <TeamInline team={match.away_team} />
            <div className="result-status text-right text-white/58">Encerrado</div>
        </Link>
    );
}

function RankingPanel({
    title,
    actionHref,
    rows,
}: {
    title: string;
    actionHref: string;
    rows: Array<{ key: string; name: string; team: TeamSummary | null; value: number; meta?: string }>;
}) {
    return (
        <Panel title={title} action="Ver todos" actionHref={actionHref}>
            <div className="divide-y divide-white/8">
                {rows.map((row, index) => (
                    <div key={row.key} className="grid grid-cols-[28px_44px_1fr_46px] items-center gap-3 px-5 py-4 text-sm text-white">
                        <span>{index + 1}</span>
                        {row.team ? (
                            <TeamAvatar team={row.team} size="sm" />
                        ) : (
                            <span className="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-base">{initials(row.name)}</span>
                        )}
                        <span className="min-w-0">
                            <span className="block truncate font-semibold">{shortName(row.name)}</span>
                            <span className="mt-1 block truncate text-xs text-white/52">{row.meta ?? row.team?.name ?? 'Sem time'}</span>
                        </span>
                        <strong className="text-right text-xl">{row.value}</strong>
                    </div>
                ))}
            </div>
        </Panel>
    );
}

function NewsPanel() {
    return (
        <Panel title="Noticias em destaque" action="Ver todas" actionHref="/noticias">
            <div className="divide-y divide-white/8 px-5">
                {newsItems.map((item) => (
                    <article key={item.title} className="grid grid-cols-[150px_1fr] gap-4 py-4 max-sm:grid-cols-1">
                        <div className={`grid h-[86px] place-items-center rounded-md bg-gradient-to-br ${item.tone} text-5xl`}>
                            {item.image}
                        </div>
                        <div className="min-w-0">
                            <h3 className="text-base font-semibold leading-6 text-white">{item.title}</h3>
                            <p className="mt-1 text-sm text-white/52">{item.time}</p>
                        </div>
                    </article>
                ))}
            </div>
        </Panel>
    );
}

function Panel({
    title,
    action,
    actionHref,
    headerSlot,
    children,
}: {
    title: string;
    action?: string;
    actionHref?: string;
    headerSlot?: React.ReactNode;
    children: React.ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
            <header className="flex min-h-[58px] items-center justify-between gap-4 border-b border-white/9 px-5">
                <h2 className="text-base font-black text-white">{title}</h2>
                {headerSlot ?? (
                    action && (
                        <Link className="text-sm font-black text-[#29c65f] transition hover:text-[#a7f8bf]" href={actionHref ?? '#'}>
                            {action}
                        </Link>
                    )
                )}
            </header>
            {children}
        </section>
    );
}

function TeamInline({ team, align = 'left' }: { team: TeamSummary; align?: 'left' | 'right' }) {
    return (
        <span className={`flex min-w-0 items-center gap-3 ${align === 'right' ? 'justify-end text-right' : ''}`}>
            {align === 'right' && <span className="truncate font-medium">{team.name}</span>}
            <TeamAvatar team={team} />
            {align === 'left' && <span className="truncate font-medium">{team.name}</span>}
        </span>
    );
}

function formatDay(value?: string | null) {
    if (!value) {
        return 'A definir';
    }

    return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' }).format(new Date(value)).replace('.', '').toUpperCase();
}

function formatTime(value?: string | null) {
    if (!value) {
        return '--:--';
    }

    return new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' }).format(new Date(value));
}

function formatGoalDiff(value: number) {
    return value > 0 ? `+${value}` : value;
}

function pointsColor(position: number) {
    if (position <= 2) {
        return 'text-[#29c65f]';
    }

    if (position === 3) {
        return 'text-[#f6c945]';
    }

    return 'text-[#ff3535]';
}

function initials(name: string) {
    return name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2);
}

function shortName(name: string) {
    const parts = name.split(' ');

    if (parts.length < 2) {
        return name;
    }

    return `${parts[0][0]}. ${parts.slice(1).join(' ')}`;
}
