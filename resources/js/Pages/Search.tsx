import { Head, Link, router } from '@inertiajs/react';
import { CalendarDays, Newspaper, Search as SearchIcon, Shield, Trophy } from 'lucide-react';
import { useState } from 'react';
import { AppShell } from '../Components/AppShell';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { MatchSummary, TeamSummary } from '../types';

type CompetitionResult = {
    name: string;
    slug: string;
    season?: string | null;
    sport: string;
};

type TeamResult = TeamSummary & {
    competition: {
        name: string;
        slug: string;
    };
};

type MatchResult = MatchSummary & {
    competition: {
        name: string;
        slug: string;
    };
};

type NewsResult = {
    slug: string;
    title: string;
    summary: string;
    category: string;
    competition: string;
    competition_slug: string;
    image_token: string;
    tone: string;
};

type Props = {
    query: string;
    results: {
        competitions: CompetitionResult[];
        teams: TeamResult[];
        matches: MatchResult[];
        news: NewsResult[];
    };
};

export default function Search({ query, results }: Props) {
    const [term, setTerm] = useState(query);
    const totalResults = Object.values(results).reduce((total, items) => total + items.length, 0);

    function submitSearch(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.get('/buscar', { q: term }, { preserveState: true });
    }

    return (
        <AppShell competitionName="Busca">
            <Head title="Busca" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <p className="text-sm font-black uppercase text-[#29c65f]">Busca global</p>
                <h1 className="mt-2 text-3xl font-black text-white">Encontre qualquer coisa no Arena ABS</h1>
                <form className="relative mt-6 max-w-3xl" onSubmit={submitSearch}>
                    <SearchIcon className="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-white/42" />
                    <input
                        autoFocus
                        className="h-14 w-full rounded-md border border-white/10 bg-white/5 pl-12 pr-32 text-base font-semibold text-white outline-none transition placeholder:text-white/35 focus:border-[#29c65f]/60"
                        onChange={(event) => setTerm(event.target.value)}
                        placeholder="Busque por Brasil, Flamengo, Copa, resultados..."
                        value={term}
                    />
                    <button className="absolute right-2 top-2 h-10 rounded-md bg-[#29c65f] px-5 text-sm font-black text-white" type="submit">
                        Buscar
                    </button>
                </form>
                {query && (
                    <p className="mt-4 text-sm font-semibold text-white/58">
                        {totalResults} resultado(s) para <span className="text-white">"{query}"</span>
                    </p>
                )}
            </section>

            {!query ? (
                <EmptySearch />
            ) : totalResults === 0 ? (
                <NoResults query={query} />
            ) : (
                <div className="grid gap-6">
                    <ResultSection title="Competicoes" icon={Trophy} count={results.competitions.length}>
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {results.competitions.map((competition) => (
                                <Link
                                    key={competition.slug}
                                    className="rounded-lg border border-white/10 bg-[#111a24]/82 p-5 text-white transition hover:border-[#29c65f]/35"
                                    href={competition.slug === 'copa-do-mundo-2026' ? '/' : `/competicoes/${competition.slug}`}
                                >
                                    <span className="block text-lg font-black">{competition.name}</span>
                                    <span className="mt-2 block text-sm font-semibold text-white/48">{competition.season ?? competition.sport}</span>
                                </Link>
                            ))}
                        </div>
                    </ResultSection>

                    <ResultSection title="Times" icon={Shield} count={results.teams.length}>
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {results.teams.map((team) => (
                                <Link
                                    key={`${team.competition.slug}-${team.slug}`}
                                    className="flex items-center gap-3 rounded-lg border border-white/10 bg-[#111a24]/82 p-4 text-white transition hover:border-[#29c65f]/35"
                                    href={`/times/${team.slug}?competition=${team.competition.slug}`}
                                >
                                    <TeamAvatar team={team} />
                                    <span className="min-w-0">
                                        <span className="block truncate font-black">{team.name}</span>
                                        <span className="mt-1 block truncate text-xs font-semibold text-white/48">{team.competition.name}</span>
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </ResultSection>

                    <ResultSection title="Jogos" icon={CalendarDays} count={results.matches.length}>
                        <div className="divide-y divide-white/8 overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82">
                            {results.matches.map((match) => (
                                <MatchResultRow key={match.slug} match={match} />
                            ))}
                        </div>
                    </ResultSection>

                    <ResultSection title="Noticias" icon={Newspaper} count={results.news.length}>
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {results.news.map((item) => (
                                <Link
                                    key={item.slug}
                                    className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 text-white transition hover:border-[#29c65f]/35"
                                    href={`/noticias?competition=${item.competition_slug}&category=${item.category}`}
                                >
                                    <div className={`grid h-28 place-items-center bg-gradient-to-br ${item.tone} text-5xl`}>
                                        {item.image_token}
                                    </div>
                                    <div className="p-4">
                                        <span className="text-xs font-black uppercase text-[#29c65f]">{item.category}</span>
                                        <h3 className="mt-2 text-sm font-black leading-5">{item.title}</h3>
                                        <p className="mt-2 text-xs font-semibold leading-5 text-white/52">{item.summary}</p>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </ResultSection>
                </div>
            )}
        </AppShell>
    );
}

function ResultSection({
    title,
    icon: Icon,
    count,
    children,
}: {
    title: string;
    icon: typeof Trophy;
    count: number;
    children: React.ReactNode;
}) {
    if (count === 0) {
        return null;
    }

    return (
        <section>
            <div className="mb-3 flex items-center gap-3 text-white">
                <Icon className="h-5 w-5 text-[#29c65f]" />
                <h2 className="text-lg font-black">{title}</h2>
                <span className="rounded-md bg-white/8 px-2 py-1 text-xs font-black text-white/48">{count}</span>
            </div>
            {children}
        </section>
    );
}

function MatchResultRow({ match }: { match: MatchResult }) {
    const isFinished = match.status === 'finished';

    return (
        <Link href={`/jogos/${match.slug}`} className="grid grid-cols-[1fr_auto_1fr_180px] items-center gap-4 px-5 py-4 text-sm text-white transition hover:bg-white/5 max-lg:grid-cols-[1fr_auto_1fr] max-lg:[&_.match-meta]:hidden">
            <TeamInline team={match.home_team} align="right" />
            <span className={`min-w-20 rounded-md px-3 py-2 text-center font-black ${isFinished ? 'bg-[#29c65f]/62' : 'bg-white/8 text-white/62'}`}>
                {isFinished ? `${match.home_score} - ${match.away_score}` : 'x'}
            </span>
            <TeamInline team={match.away_team} />
            <span className="match-meta text-right text-xs font-semibold text-white/48">
                {match.competition.name}
            </span>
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

function EmptySearch() {
    return (
        <section className="rounded-lg border border-white/10 bg-[#111a24]/82 p-8 text-center shadow-2xl shadow-black/10">
            <SearchIcon className="mx-auto h-10 w-10 text-[#29c65f]" />
            <h2 className="mt-4 text-xl font-black text-white">Digite um termo para buscar</h2>
            <p className="mt-2 text-sm font-semibold text-white/58">Experimente Brasil, Flamengo, Copa, gols ou Resultados.</p>
        </section>
    );
}

function NoResults({ query }: { query: string }) {
    return (
        <section className="rounded-lg border border-white/10 bg-[#111a24]/82 p-8 text-center shadow-2xl shadow-black/10">
            <h2 className="text-xl font-black text-white">Nenhum resultado encontrado</h2>
            <p className="mt-2 text-sm font-semibold text-white/58">Nao encontramos nada para "{query}".</p>
        </section>
    );
}
