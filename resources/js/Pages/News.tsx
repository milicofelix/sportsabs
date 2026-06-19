import { Head, Link } from '@inertiajs/react';
import { Newspaper, Sparkles, Tag, Trophy, type LucideIcon } from 'lucide-react';
import { AppShell } from '../Components/AppShell';

type CompetitionFilter = {
    name: string;
    slug: string;
};

type NewsItem = {
    slug: string;
    title: string;
    summary: string;
    category: string;
    competition: string;
    competition_slug: string;
    published_at: string;
    image_token: string;
    tone: string;
    featured: boolean;
};

type Props = {
    filters: {
        competition?: string;
        category?: string;
    };
    competitions: CompetitionFilter[];
    categories: string[];
    news: NewsItem[];
};

export default function News({ filters, competitions, categories, news }: Props) {
    const featured = news.find((item) => item.featured) ?? news[0];
    const regularNews = featured ? news.filter((item) => item.slug !== featured.slug) : news;

    return (
        <AppShell competitionName="Noticias">
            <Head title="Noticias" />

            <section className="mb-6 rounded-lg border border-white/10 bg-[#111a24]/82 p-6 shadow-2xl shadow-black/10">
                <div className="flex flex-wrap items-start justify-between gap-5">
                    <div>
                        <p className="text-sm font-black uppercase text-[#29c65f]">Central editorial</p>
                        <h1 className="mt-2 text-3xl font-black text-white">Noticias em destaque</h1>
                        <p className="mt-3 max-w-2xl text-sm font-medium leading-6 text-white/62">
                            Conteudo demo para validar fluxo editorial. Depois podemos conectar API, RSS, painel admin ou IA de resumo.
                        </p>
                    </div>
                    <div className="grid grid-cols-3 gap-3 max-sm:grid-cols-1">
                        <Metric icon={Newspaper} label="Noticias" value={news.length} />
                        <Metric icon={Trophy} label="Competicoes" value={competitions.length} />
                        <Metric icon={Tag} label="Categorias" value={categories.length} />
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
                <div className="flex gap-2 overflow-x-auto pb-1">
                    <FilterLink active={!filters.category} href={filterHref({ ...filters, category: '' })}>
                        Todas
                    </FilterLink>
                    {categories.map((category) => (
                        <FilterLink
                            key={category}
                            active={filters.category === category}
                            href={filterHref({ ...filters, category })}
                        >
                            {category}
                        </FilterLink>
                    ))}
                </div>
            </section>

            {featured ? (
                <section className="mb-6 grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
                    <FeaturedNews item={featured} />
                    <section className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10">
                        <header className="flex min-h-[58px] items-center gap-3 border-b border-white/9 px-5">
                            <Sparkles className="h-5 w-5 text-[#29c65f]" />
                            <h2 className="text-base font-black text-white">Mais recentes</h2>
                        </header>
                        <div className="divide-y divide-white/8">
                            {regularNews.slice(0, 4).map((item) => (
                                <CompactNews key={item.slug} item={item} />
                            ))}
                        </div>
                    </section>
                </section>
            ) : null}

            <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                {regularNews.map((item) => (
                    <NewsCard key={item.slug} item={item} />
                ))}
            </section>
        </AppShell>
    );
}

function FeaturedNews({ item }: { item: NewsItem }) {
    return (
        <article className="grid min-h-[360px] overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10 md:grid-cols-[1fr_0.8fr]">
            <div className="p-7">
                <span className="rounded-md bg-[#29c65f]/15 px-3 py-1 text-xs font-black uppercase text-[#29c65f]">{item.category}</span>
                <h2 className="mt-6 max-w-2xl text-4xl font-black leading-tight text-white">{item.title}</h2>
                <p className="mt-4 max-w-xl text-sm font-medium leading-6 text-white/64">{item.summary}</p>
                <div className="mt-6 text-sm font-semibold text-white/48">
                    {item.competition} · {formatDate(item.published_at)}
                </div>
            </div>
            <div className={`grid min-h-64 place-items-center bg-gradient-to-br ${item.tone} text-8xl`}>
                {item.image_token}
            </div>
        </article>
    );
}

function NewsCard({ item }: { item: NewsItem }) {
    return (
        <article className="overflow-hidden rounded-lg border border-white/10 bg-[#111a24]/82 shadow-2xl shadow-black/10 transition hover:border-[#29c65f]/35">
            <div className={`grid h-40 place-items-center bg-gradient-to-br ${item.tone} text-6xl`}>
                {item.image_token}
            </div>
            <div className="p-5">
                <span className="text-xs font-black uppercase text-[#29c65f]">{item.category}</span>
                <h3 className="mt-3 text-lg font-black leading-6 text-white">{item.title}</h3>
                <p className="mt-3 text-sm font-medium leading-6 text-white/58">{item.summary}</p>
                <p className="mt-4 text-xs font-semibold text-white/42">{item.competition} · {formatDate(item.published_at)}</p>
            </div>
        </article>
    );
}

function CompactNews({ item }: { item: NewsItem }) {
    return (
        <article className="grid grid-cols-[82px_1fr] gap-4 px-5 py-4">
            <div className={`grid h-16 place-items-center rounded-md bg-gradient-to-br ${item.tone} text-3xl`}>
                {item.image_token}
            </div>
            <div className="min-w-0">
                <h3 className="truncate text-sm font-black text-white">{item.title}</h3>
                <p className="mt-1 truncate text-xs font-semibold text-white/48">{item.competition}</p>
                <p className="mt-2 text-xs font-semibold text-[#29c65f]">{item.category}</p>
            </div>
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

function filterHref(filters: { competition?: string; category?: string }) {
    const params = new URLSearchParams();

    if (filters.competition) {
        params.set('competition', filters.competition);
    }

    if (filters.category) {
        params.set('category', filters.category);
    }

    const query = params.toString();

    return query ? `/noticias?${query}` : '/noticias';
}

function formatDate(value: string) {
    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}
