import { Head, Link } from '@inertiajs/react';
import { Bell, CalendarDays, Star, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppShell } from '../Components/AppShell';
import { FavoriteTeamButton } from '../Components/FavoriteTeamButton';
import { TeamAvatar } from '../Components/TeamAvatar';
import { useFavoriteTeams } from '../Hooks/useFavoriteTeams';
import type { MatchSummary, TeamSummary } from '../types';

type CompetitionSummary = {
    name: string;
    slug: string;
    season?: string | null;
    teams_count: number;
    matches_count: number;
};

type FavoriteTeam = TeamSummary & {
    competition: Pick<CompetitionSummary, 'name' | 'slug'>;
};

type FavoriteMatch = MatchSummary & {
    competition: Pick<CompetitionSummary, 'name' | 'slug'>;
};

type Props = {
    competitions: CompetitionSummary[];
    teams: FavoriteTeam[];
    upcomingMatches: FavoriteMatch[];
};

export default function Favorites({ competitions, teams, upcomingMatches }: Props) {
    const { favoriteSlugs } = useFavoriteTeams();
    const favoriteTeams = teams.filter((team) => favoriteSlugs.includes(team.slug));
    const favoriteMatches = upcomingMatches.filter((match) => (
        favoriteSlugs.includes(match.home_team.slug) || favoriteSlugs.includes(match.away_team.slug)
    ));

    return (
        <AppShell competitionName="Favoritos">
            <Head title="Favoritos" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">Central do torcedor</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Favoritos e proximos jogos</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Seus times ficam salvos neste navegador. Quando adicionarmos usuarios, essa preferencia pode migrar para o backend.
                        </p>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <Metric icon={Star} label="Favoritos" value={favoriteTeams.length} />
                        <Metric icon={CalendarDays} label="Jogos" value={favoriteMatches.length} />
                    </div>
                </div>
            </section>

            {favoriteTeams.length === 0 ? (
                <EmptyState teams={teams.slice(0, 6)} />
            ) : (
                <div className="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                    <Panel title="Meus times">
                        <div className="grid gap-px bg-white/8 sm:grid-cols-2">
                            {favoriteTeams.map((team) => (
                                <div key={`${team.competition.slug}-${team.slug}`} className="bg-[#111a24] p-5">
                                    <div className="flex items-center justify-between gap-3">
                                        <Link href={`/times/${team.slug}?competition=${team.competition.slug}`} className="flex min-w-0 items-center gap-3 text-white hover:text-[#29c65f]">
                                            <TeamAvatar team={team} />
                                            <span className="min-w-0">
                                                <span className="block truncate font-black">{team.name}</span>
                                                <span className="mt-1 block truncate text-xs font-semibold text-white/48">{team.competition.name}</span>
                                            </span>
                                        </Link>
                                        <FavoriteTeamButton teamSlug={team.slug} variant="icon" />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </Panel>

                    <Panel title="Proximos jogos dos favoritos">
                        {favoriteMatches.length ? (
                            <div className="divide-y divide-white/8">
                                {favoriteMatches.map((match) => (
                                    <FavoriteMatchRow key={match.slug} match={match} />
                                ))}
                            </div>
                        ) : (
                            <p className="p-6 text-sm font-semibold text-white/58">Nenhum jogo futuro encontrado para seus favoritos.</p>
                        )}
                    </Panel>
                </div>
            )}

            <Panel title="Competicoes monitoradas" className="mt-6">
                <div className="grid gap-px bg-white/8 sm:grid-cols-2 xl:grid-cols-3">
                    {competitions.map((competition) => (
                        <Link
                            key={competition.slug}
                            className="bg-[#111a24] p-5 text-white transition hover:bg-white/6"
                            href={competition.slug === 'copa-do-mundo-2026' ? '/' : `/competicoes/${competition.slug}`}
                        >
                            <span className="block font-black">{competition.name}</span>
                            <span className="mt-2 block text-sm font-semibold text-white/50">
                                {competition.teams_count} times · {competition.matches_count} jogos
                            </span>
                        </Link>
                    ))}
                </div>
            </Panel>
        </AppShell>
    );
}

function EmptyState({ teams }: { teams: FavoriteTeam[] }) {
    return (
        <Panel title="Escolha seus primeiros favoritos">
            <div className="grid gap-px bg-white/8 sm:grid-cols-2 xl:grid-cols-3">
                {teams.map((team) => (
                    <div key={`${team.competition.slug}-${team.slug}`} className="flex items-center justify-between gap-3 bg-[#111a24] p-5">
                        <Link href={`/times/${team.slug}?competition=${team.competition.slug}`} className="flex min-w-0 items-center gap-3 text-white">
                            <TeamAvatar team={team} />
                            <span className="min-w-0">
                                <span className="block truncate font-black">{team.name}</span>
                                <span className="mt-1 block truncate text-xs font-semibold text-white/48">{team.competition.name}</span>
                            </span>
                        </Link>
                        <FavoriteTeamButton teamSlug={team.slug} variant="icon" />
                    </div>
                ))}
            </div>
        </Panel>
    );
}

function FavoriteMatchRow({ match }: { match: FavoriteMatch }) {
    return (
        <Link href={`/jogos/${match.slug}`} className="grid grid-cols-[120px_1fr_auto_1fr] items-center gap-4 px-5 py-4 text-sm text-white transition hover:bg-white/5 max-md:grid-cols-[1fr_auto_1fr] max-md:[&_.match-date]:hidden">
            <span className="match-date text-white/52">{formatDate(match.starts_at)}</span>
            <TeamInline team={match.home_team} align="right" />
            <span className="rounded-md bg-white/8 px-3 py-2 text-xs font-black text-white/58">x</span>
            <TeamInline team={match.away_team} />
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

function Metric({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: number }) {
    return (
        <div className="min-w-32 rounded-md border border-white/10 bg-white/5 p-4 text-white">
            <Icon className="mb-3 h-5 w-5 text-[#29c65f]" />
            <span className="block text-2xl font-black">{value}</span>
            <span className="mt-1 block text-xs font-bold uppercase text-white/50">{label}</span>
        </div>
    );
}

function Panel({
    title,
    children,
    className = '',
}: {
    title: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section className={`overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10 ${className}`}>
            <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                <Bell className="h-5 w-5 text-[#29c65f]" />
                <h2 className="text-base font-black text-white">{title}</h2>
            </header>
            {children}
        </section>
    );
}

function formatDate(value?: string | null) {
    if (!value) {
        return 'A definir';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        month: 'short',
    }).format(new Date(value));
}
