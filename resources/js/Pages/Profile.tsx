import { Head, Link } from '@inertiajs/react';
import {
    Bell,
    CalendarDays,
    ChevronRight,
    Settings,
    ShieldCheck,
    Star,
    Trophy,
    UserRound,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { AppShell } from '../Components/AppShell';
import { FavoriteTeamButton } from '../Components/FavoriteTeamButton';
import { TeamAvatar } from '../Components/TeamAvatar';
import { useFavoriteTeams } from '../Hooks/useFavoriteTeams';
import { useUserPreferences } from '../Hooks/useUserPreferences';
import type { MatchSummary, TeamSummary } from '../types';

type CompetitionSummary = {
    name: string;
    slug: string;
    season?: string | null;
    teams_count: number;
    matches_count: number;
};

type ProfileTeam = TeamSummary & {
    competition: Pick<CompetitionSummary, 'name' | 'slug'>;
};

type ProfileMatch = MatchSummary & {
    competition: Pick<CompetitionSummary, 'name' | 'slug'>;
};

type Props = {
    competitions: CompetitionSummary[];
    teams: ProfileTeam[];
    upcomingMatches: ProfileMatch[];
};

export default function Profile({ competitions, teams, upcomingMatches }: Props) {
    const { favoriteSlugs } = useFavoriteTeams();
    const { preferences } = useUserPreferences();
    const favoriteTeams = teams.filter((team) => favoriteSlugs.includes(team.slug));
    const favoriteMatches = upcomingMatches.filter((match) => (
        favoriteSlugs.includes(match.home_team.slug) || favoriteSlugs.includes(match.away_team.slug)
    ));
    const defaultCompetition = competitions.find((competition) => competition.slug === preferences.defaultCompetition) ?? competitions[0];
    const enabledAlerts = [
        preferences.matchNotifications,
        preferences.dailyDigest,
        preferences.soundAlerts,
    ].filter(Boolean).length;

    return (
        <AppShell competitionName="Perfil">
            <Head title="Perfil" />

            <section className="mb-6 overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
                <div className="grid gap-6 p-6 lg:grid-cols-[1fr_auto] lg:items-center">
                    <div className="flex min-w-0 items-start gap-4">
                        <span className="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-[#b76440] text-white ring-4 ring-white/8">
                            <UserRound className="h-8 w-8" aria-hidden="true" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-sm font-black uppercase text-[#29c65f]">Perfil local</p>
                            <h1 className="mt-2 text-3xl font-black text-white">Sua central Arena ABS</h1>
                            <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                                Favoritos, preferencias e atalhos ficam salvos neste navegador enquanto preparamos a camada de usuario real.
                            </p>
                        </div>
                    </div>

                    <div className="grid grid-cols-3 gap-3 max-sm:grid-cols-1">
                        <Metric icon={Star} label="Favoritos" value={favoriteTeams.length} />
                        <Metric icon={Bell} label="Alertas" value={enabledAlerts} />
                        <Metric icon={Trophy} label="Competicoes" value={competitions.length} />
                    </div>
                </div>
            </section>

            <div className="grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
                <Panel title="Meus favoritos" icon={Star}>
                    {favoriteTeams.length ? (
                        <div className="grid gap-px bg-white/8 sm:grid-cols-2">
                            {favoriteTeams.map((team) => (
                                <TeamCard key={team.slug} team={team} />
                            ))}
                        </div>
                    ) : (
                        <EmptyFavorites teams={teams.slice(0, 6)} />
                    )}
                </Panel>

                <Panel title="Proximos jogos dos favoritos" icon={CalendarDays}>
                    {favoriteMatches.length ? (
                        <div className="divide-y divide-white/8">
                            {favoriteMatches.slice(0, 5).map((match) => (
                                <MatchRow key={match.slug} match={match} />
                            ))}
                        </div>
                    ) : (
                        <div className="p-5">
                            <p className="text-sm font-semibold leading-6 text-white/58">
                                Nenhum jogo futuro encontrado para os times favoritados.
                            </p>
                            <Link className="mt-4 inline-flex h-10 items-center rounded-md bg-[#29c65f] px-4 text-sm font-black text-white" href="/jogos">
                                Ver calendario
                            </Link>
                        </div>
                    )}
                </Panel>
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                <Panel title="Preferencias atuais" icon={Settings}>
                    <div className="grid gap-px bg-white/8 sm:grid-cols-2">
                        <PreferenceItem label="Competicao padrao" value={defaultCompetition?.name ?? 'Copa do Mundo 2026'} />
                        <PreferenceItem label="Alertas de jogos" value={preferences.matchNotifications ? 'Ativos' : 'Inativos'} />
                        <PreferenceItem label="Resumo diario" value={preferences.dailyDigest ? 'Ativo' : 'Inativo'} />
                        <PreferenceItem label="Tabela compacta" value={preferences.compactTables ? 'Ativa' : 'Inativa'} />
                    </div>
                </Panel>

                <Panel title="Atalhos" icon={ShieldCheck}>
                    <div className="divide-y divide-white/8">
                        <Shortcut href="/favoritos" icon={Star} label="Gerenciar favoritos" />
                        <Shortcut
                            href={defaultCompetition?.slug === 'copa-do-mundo-2026' ? '/' : `/competicoes/${defaultCompetition?.slug ?? 'copa-do-mundo-2026'}`}
                            icon={Trophy}
                            label="Abrir competicao padrao"
                        />
                        <Shortcut href="/configuracoes" icon={Settings} label="Ajustar preferencias" />
                    </div>
                </Panel>
            </div>
        </AppShell>
    );
}

function TeamCard({ team }: { team: ProfileTeam }) {
    return (
        <div className="bg-[#111a24] p-5">
            <div className="flex items-center justify-between gap-3">
                <Link href={`/times/${team.slug}?competition=${team.competition.slug}`} className="flex min-w-0 items-center gap-3 text-white transition hover:text-[#29c65f]">
                    <TeamAvatar team={team} />
                    <span className="min-w-0">
                        <span className="block truncate font-black">{team.name}</span>
                        <span className="mt-1 block truncate text-xs font-semibold text-white/48">{team.competition.name}</span>
                    </span>
                </Link>
                <FavoriteTeamButton teamSlug={team.slug} variant="icon" />
            </div>
        </div>
    );
}

function EmptyFavorites({ teams }: { teams: ProfileTeam[] }) {
    return (
        <div className="p-5">
            <p className="text-sm font-semibold leading-6 text-white/58">
                Voce ainda nao escolheu favoritos. Selecione alguns times para personalizar seu perfil.
            </p>
            <div className="mt-5 grid gap-3 sm:grid-cols-2">
                {teams.map((team) => (
                    <div key={`${team.competition.slug}-${team.slug}`} className="flex items-center justify-between gap-3 rounded-md border border-white/10 bg-white/5 p-3">
                        <Link href={`/times/${team.slug}?competition=${team.competition.slug}`} className="flex min-w-0 items-center gap-3 text-white">
                            <TeamAvatar team={team} />
                            <span className="truncate text-sm font-black">{team.name}</span>
                        </Link>
                        <FavoriteTeamButton teamSlug={team.slug} variant="icon" />
                    </div>
                ))}
            </div>
        </div>
    );
}

function MatchRow({ match }: { match: ProfileMatch }) {
    return (
        <Link href={`/jogos/${match.slug}`} className="grid grid-cols-[112px_1fr_auto_1fr] items-center gap-4 px-5 py-4 text-sm text-white transition hover:bg-white/5 max-md:grid-cols-[1fr_auto_1fr] max-md:[&_.match-date]:hidden">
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

function PreferenceItem({ label, value }: { label: string; value: string }) {
    return (
        <div className="bg-[#111a24] p-5">
            <span className="block text-xs font-black uppercase text-white/42">{label}</span>
            <strong className="mt-2 block text-base text-white">{value}</strong>
        </div>
    );
}

function Shortcut({ href, icon: Icon, label }: { href: string; icon: LucideIcon; label: string }) {
    return (
        <Link className="flex items-center justify-between gap-4 px-5 py-4 text-white transition hover:bg-white/5" href={href}>
            <span className="flex min-w-0 items-center gap-3">
                <span className="grid h-10 w-10 place-items-center rounded-md bg-white/8">
                    <Icon className="h-5 w-5 text-[#29c65f]" aria-hidden="true" />
                </span>
                <span className="truncate text-sm font-black">{label}</span>
            </span>
            <ChevronRight className="h-5 w-5 text-white/38" aria-hidden="true" />
        </Link>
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
    icon: Icon,
    children,
    className = '',
}: {
    title: string;
    icon: LucideIcon;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section className={`overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10 ${className}`}>
            <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                <Icon className="h-5 w-5 text-[#29c65f]" aria-hidden="true" />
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
