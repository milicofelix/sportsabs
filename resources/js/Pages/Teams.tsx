import { Head, Link, router } from '@inertiajs/react';
import { Search, Shield, Star, Users, type LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { AppShell } from '../Components/AppShell';
import { FavoriteTeamButton } from '../Components/FavoriteTeamButton';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { TeamSummary } from '../types';

type CompetitionFilter = {
    name: string;
    slug: string;
    country?: string | null;
    teams_count: number;
};

type SportsEventFilter = {
    name: string;
    slug: string;
    sport: string;
    competitions_count: number;
};

type TeamCard = TeamSummary & {
    players_count: number;
    competition: Pick<CompetitionFilter, 'name' | 'slug'>;
};

type Props = {
    filters: {
        event?: string;
        competition?: string;
        search?: string;
    };
    competition?: CompetitionFilter | null;
    events: SportsEventFilter[];
    competitions: CompetitionFilter[];
    teams: TeamCard[];
};

export default function Teams({ competition, filters, events, competitions, teams }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    function submitSearch(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.get('/times', { ...filters, search }, { preserveState: true });
    }

    return (
        <AppShell competitionCountry={competition?.country} competitionName="Times">
            <Head title="Times" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">Central de times</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Clubes e selecoes</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Encontre times por competicao, favorite os principais e acesse elenco, campanha e jogos rapidamente.
                        </p>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <Metric icon={Shield} label="Times" value={teams.length} />
                        <Metric icon={Star} label="Competicoes" value={competitions.length} />
                    </div>
                </div>
            </section>

            <section className="mb-6 grid gap-4 xl:grid-cols-[1fr_360px]">
                <div className="flex gap-3 overflow-x-auto pb-1 xl:col-span-2">
                    {events.map((event) => (
                        <FilterLink
                            key={event.slug}
                            active={filters.event === event.slug}
                            href={filterHref({ event: event.slug, competition: '', search: filters.search })}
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

                <form className="relative" onSubmit={submitSearch}>
                    <Search className="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-white/42" />
                    <input
                        className="h-11 w-full rounded-md border border-white/10 bg-white/5 pl-11 pr-4 text-sm font-semibold text-white outline-none transition placeholder:text-white/35 focus:border-[#29c65f]/60"
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Buscar time"
                        value={search}
                    />
                </form>
            </section>

            {teams.length ? (
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                    {teams.map((team) => (
                        <TeamCardItem key={`${team.competition.slug}-${team.slug}`} team={team} />
                    ))}
                </section>
            ) : (
                <section className="rounded-lg border border-white/10 bg-[#111a24]/82 p-8 text-center shadow-2xl shadow-black/10">
                    <h2 className="text-xl font-black text-white">Nenhum time encontrado</h2>
                    <p className="mt-2 text-sm font-semibold text-white/58">Tente limpar a busca ou trocar a competicao selecionada.</p>
                </section>
            )}
        </AppShell>
    );
}

function TeamCardItem({ team }: { team: TeamCard }) {
    const teamHref = `/times/${team.slug}?competition=${team.competition.slug}`;

    return (
        <article className="rounded-lg border border-white/10 bg-[#111a24]/82 p-5 shadow-2xl shadow-black/10 transition hover:border-[#29c65f]/35">
            <div className="flex items-start justify-between gap-3">
                <Link href={teamHref} className="flex min-w-0 items-center gap-3 text-white hover:text-[#29c65f]">
                    <TeamAvatar team={team} size="lg" />
                    <span className="min-w-0">
                        <span className="block truncate text-lg font-black">{team.name}</span>
                        <span className="mt-1 block truncate text-xs font-semibold text-white/48">{team.competition.name}</span>
                    </span>
                </Link>
                <FavoriteTeamButton teamSlug={team.slug} variant="icon" />
            </div>

            <dl className="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-md bg-white/8 text-sm">
                <div className="bg-[#0d1720] p-3">
                    <dt className="text-xs font-bold uppercase text-white/42">Grupo</dt>
                    <dd className="mt-1 font-black text-white">{team.group_name ?? 'Geral'}</dd>
                </div>
                <div className="bg-[#0d1720] p-3">
                    <dt className="text-xs font-bold uppercase text-white/42">Elenco</dt>
                    <dd className="mt-1 font-black text-white">{team.players_count}</dd>
                </div>
            </dl>

            <Link
                className="mt-4 inline-flex h-10 items-center rounded-md bg-white/7 px-4 text-sm font-black text-white transition hover:bg-[#29c65f] hover:text-white"
                href={teamHref}
            >
                Ver time
            </Link>
        </article>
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

function filterHref(filters: { event?: string; competition?: string; search?: string }) {
    const params = new URLSearchParams();

    if (filters.event) {
        params.set('event', filters.event);
    }

    if (filters.competition) {
        params.set('competition', filters.competition);
    }

    if (filters.search) {
        params.set('search', filters.search);
    }

    const query = params.toString();

    return query ? `/times?${query}` : '/times';
}
