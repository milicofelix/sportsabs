import { Link } from '@inertiajs/react';
import {
    BarChart3,
    Brain,
    CalendarDays,
    Database,
    Home,
    ListOrdered,
    Network,
    Newspaper,
    PanelLeftClose,
    PanelLeftOpen,
    Search,
    Settings,
    Shield,
    Star,
    Trophy,
    UserRound,
    Video,
    Volleyball,
} from 'lucide-react';
import { useEffect, useState, type PropsWithChildren } from 'react';
import { useUserPreferences } from '../Hooks/useUserPreferences';
import { NotificationBell } from './NotificationBell';

type Props = PropsWithChildren<{
    competitionName?: string;
    competitionCountry?: string | null;
}>;

const tabs = [
    { label: 'Inicio', href: '/' },
    { label: 'Jogos', href: '/jogos' },
    { label: 'Classificacao', href: '/classificacao' },
    { label: 'Analises', href: '/analises' },
    { label: 'Times', href: '/times' },
    { label: 'Estatisticas', href: '/estatisticas' },
    { label: 'Noticias', href: '/noticias' },
];
const sidebarItems = [
    { label: 'Inicio', icon: Home, href: '/' },
    { label: 'Jogos', icon: CalendarDays, href: '/jogos' },
    { label: 'Classificacao', icon: ListOrdered, href: '/classificacao' },
    { label: 'Analises IA', icon: Brain, href: '/analises' },
    { label: 'Mata-mata', icon: Network, href: '/mata-mata' },
    { label: 'Times', icon: Trophy, href: '/times' },
    { label: 'Estatisticas', icon: BarChart3, href: '/estatisticas' },
    { label: 'Artilharia', icon: Shield, href: '/estatisticas#artilharia' },
    { label: 'Noticias', icon: Newspaper, href: '/noticias' },
    { label: 'Favoritos', icon: Star, href: '/favoritos' },
    { label: 'Importacoes', icon: Database, href: '/importacoes' },
    { label: 'Configuracoes', icon: Settings, href: '/configuracoes' },
];
const mobileItems = [
    { label: 'Campeonatos', icon: Trophy, href: '/' },
    { label: 'Jogos', icon: CalendarDays, href: '/jogos' },
    { label: 'Estatisticas', icon: BarChart3, href: '/estatisticas' },
    { label: 'Favoritos', icon: Star, href: '/favoritos' },
    { label: 'Ajustes', icon: Settings, href: '/configuracoes' },
];
const competitionAwarePaths = new Set(['/jogos', '/classificacao', '/analises', '/mata-mata', '/times', '/estatisticas', '/noticias']);

export function AppShell({ children, competitionName = 'Copa do Mundo 2026', competitionCountry = null }: Props) {
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '/';
    const currentHash = typeof window !== 'undefined' ? window.location.hash : '';
    const currentCompetitionSlug = currentCompetitionFromLocation();
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const { preferences, updatePreference } = useUserPreferences();
    const hrefFor = (href: string) => competitionAwareHref(href, currentCompetitionSlug);
    const homeHref = currentCompetitionSlug ? `/competicoes/${currentCompetitionSlug}` : '/';

    useEffect(() => {
        setSidebarCollapsed(window.localStorage.getItem('arena-abs-sidebar-collapsed') === 'true');
    }, []);

    const toggleSidebar = () => {
        setSidebarCollapsed((current) => {
            const next = !current;

            window.localStorage.setItem('arena-abs-sidebar-collapsed', String(next));

            return next;
        });
    };

    return (
        <div
            className="min-h-screen pb-24 lg:grid lg:pb-0"
            style={{ gridTemplateColumns: sidebarCollapsed ? '88px minmax(0, 1fr)' : '290px minmax(0, 1fr)' }}
        >
            <aside className="relative hidden border-r border-white/10 bg-[#050b11]/92 transition-[width] duration-300 lg:flex lg:min-h-screen lg:flex-col">
                <button
                    aria-label={sidebarCollapsed ? 'Mostrar menu lateral' : 'Ocultar menu lateral'}
                    className="absolute -right-4 top-7 z-30 grid h-9 w-9 place-items-center rounded-full border border-white/12 bg-[#0b141d] text-white shadow-lg shadow-black/20 transition hover:border-[#29c65f]/60 hover:text-[#29c65f]"
                    onClick={toggleSidebar}
                    title={sidebarCollapsed ? 'Mostrar menu' : 'Ocultar menu'}
                    type="button"
                >
                    {sidebarCollapsed ? <PanelLeftOpen className="h-4 w-4" /> : <PanelLeftClose className="h-4 w-4" />}
                </button>

                <div className={`${sidebarCollapsed ? 'px-4' : 'px-5'} border-b border-white/10 py-7`}>
                    <Link href={homeHref} className={`flex items-center gap-3 text-white ${sidebarCollapsed ? 'justify-center' : ''}`}>
                        <span className="grid h-12 w-12 place-items-center rounded-full bg-[#29c65f]/16 ring-1 ring-[#29c65f]/35">
                            <Shield className="h-7 w-7 fill-[#29c65f]/25 text-[#29c65f]" aria-hidden="true" />
                        </span>
                        <span className={`${sidebarCollapsed ? 'hidden' : 'block'} text-2xl font-black`}>
                            ARENA <span className="text-[#29c65f]">ABS</span>
                        </span>
                    </Link>
                </div>

                <nav className={`${sidebarCollapsed ? 'px-3' : 'px-4'} flex-1 space-y-2 py-6`}>
                    {sidebarItems.map(({ label, icon: Icon, href }) => {
                        const baseHref = href.split('#')[0];
                        const targetHash = href.includes('#') ? `#${href.split('#')[1]}` : '';
                        const active = href === '/'
                            ? label === 'Inicio' && (currentPath === '/' || currentPath.startsWith('/competicoes/'))
                            : currentPath.startsWith(baseHref) && (targetHash === '' ? currentHash !== '#artilharia' : currentHash === targetHash);
                        const itemHref = hrefFor(href);

                        return (
                            <Link
                                key={label}
                                aria-label={sidebarCollapsed ? label : undefined}
                                className={`flex h-12 w-full items-center rounded-md text-sm font-bold transition ${
                                    active ? 'bg-[#29c65f] text-white shadow-lg shadow-[#29c65f]/18' : 'text-white/82 hover:bg-white/7 hover:text-white'
                                } ${sidebarCollapsed ? 'justify-center px-0' : 'gap-4 px-4'}`}
                                href={itemHref}
                                title={sidebarCollapsed ? label : undefined}
                            >
                                <Icon className="h-5 w-5" aria-hidden="true" />
                                <span className={sidebarCollapsed ? 'hidden' : 'block'}>{label}</span>
                            </Link>
                        );
                    })}
                </nav>

                <div className={`${sidebarCollapsed ? 'hidden' : 'block'} px-5 pb-8`}>
                    <div className="overflow-hidden rounded-lg border border-white/12 bg-gradient-to-br from-[#10241b] to-[#081018] p-5">
                        <div className="mb-4 flex min-h-28 items-end justify-between gap-3">
                            <div>
                                <h2 className="text-base font-black text-white">Acompanhe seu time favorito</h2>
                                <p className="mt-2 text-xs font-medium leading-5 text-white/64">Ative as notificacoes e nao perca nenhum lance.</p>
                            </div>
                            <div className="grid h-28 w-16 rotate-6 place-items-center rounded-md border border-[#29c65f]/35 bg-[#0d171f] text-3xl shadow-2xl">
                                ⚽
                            </div>
                        </div>
                        <button
                            className="h-11 rounded-md bg-[#29c65f] px-4 text-sm font-black text-white transition hover:bg-[#24b756]"
                            onClick={() => updatePreference('matchNotifications', !preferences.matchNotifications)}
                            type="button"
                        >
                            {preferences.matchNotifications ? 'Notificacoes ativas' : 'Ativar notificacoes'}
                        </button>
                    </div>

                    <div className="mt-8 border-t border-white/10 pt-6 text-xs font-medium text-white/55">
                        <p>© 2026 Arena ABS</p>
                        <p className="mt-2">Todos os direitos reservados.</p>
                        <div className="mt-5 flex gap-3">
                            {[Volleyball, Star, Video, Shield].map((Icon, index) => (
                                <span key={index} className="grid h-9 w-9 place-items-center rounded-full border border-white/12 bg-white/5">
                                    <Icon className="h-4 w-4" aria-hidden="true" />
                                </span>
                            ))}
                        </div>
                    </div>
                </div>
            </aside>

            <div className="min-w-0">
                <header className="sticky top-0 z-20 border-b border-white/10 bg-[#071018]/92 text-white backdrop-blur-xl">
                    <div className="flex min-h-[92px] items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-9">
                        <div className="flex min-w-0 flex-1 items-center gap-4">
                            <span className="text-4xl" aria-hidden="true">🏆</span>
                            <div className="min-w-0 max-w-[min(56rem,calc(100vw-11rem))] flex-1">
                                <h1 className="truncate text-2xl font-black">{competitionName}</h1>
                                <div className="mt-1 flex flex-wrap items-center gap-2 overflow-hidden">
                                    <span className="inline-flex rounded-md bg-[#29c65f]/15 px-3 py-1 text-xs font-black text-[#29c65f]">
                                        Em andamento
                                    </span>
                                    {competitionCountry && (
                                        <span className="inline-flex max-w-full whitespace-normal rounded-md border border-white/10 bg-white/5 px-3 py-1 text-xs font-black leading-5 text-white/72">
                                            Sede: {competitionCountry}
                                        </span>
                                    )}
                                </div>
                            </div>
                        </div>

                        <nav className="hidden shrink-0 items-center gap-7 xl:flex">
                            {tabs.map((tab) => {
                                const active = tab.href === '/' ? currentPath === '/' || currentPath.startsWith('/competicoes/') : currentPath.startsWith(tab.href);
                                const tabHref = hrefFor(tab.href);

                                return (
                                <Link
                                    key={tab.label}
                                    className={`relative h-10 text-sm font-bold transition ${
                                        active ? 'text-[#29c65f]' : 'text-white/82 hover:text-white'
                                    }`}
                                    href={tabHref}
                                >
                                    {tab.label}
                                    {active && <span className="absolute inset-x-0 -bottom-2 h-1 rounded-full bg-[#29c65f]" />}
                                </Link>
                            )})}
                        </nav>

                        <div className="flex shrink-0 items-center gap-3">
                            <Link className="grid h-12 w-12 place-items-center rounded-full border border-white/12 bg-white/5" href="/buscar" aria-label="Pesquisar">
                                <Search className="h-5 w-5" />
                            </Link>
                            <NotificationBell />
                            <Link className="grid h-12 w-12 place-items-center rounded-full bg-[#b76440] text-white transition hover:ring-2 hover:ring-[#29c65f]/60" href="/perfil" aria-label="Perfil">
                                <UserRound className="h-6 w-6" />
                            </Link>
                        </div>
                    </div>
                </header>

                <main className="px-4 py-6 sm:px-6 lg:px-9">{children}</main>
            </div>

            <nav className="fixed inset-x-0 bottom-0 z-30 border-t border-white/10 bg-[#071018] md:hidden">
                <div className="grid grid-cols-5">
                    {mobileItems.map(({ label, icon: Icon, href }, index) => {
                        const active = href === '/' ? index === 0 && (currentPath === '/' || currentPath.startsWith('/competicoes/')) : currentPath.startsWith(href);
                        const itemHref = hrefFor(href);

                        return (
                        <Link
                            key={label}
                            className={`flex h-16 flex-col items-center justify-center gap-1 text-[11px] font-semibold ${
                                active ? 'text-[#29c65f]' : 'text-white/58'
                            }`}
                            href={itemHref}
                        >
                            <Icon className="h-5 w-5" aria-hidden="true" />
                            <span>{label}</span>
                        </Link>
                    )})}
                </div>
            </nav>
        </div>
    );
}

function currentCompetitionFromLocation(): string | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const params = new URLSearchParams(window.location.search);
    const queryCompetition = params.get('competition');

    if (queryCompetition) {
        return queryCompetition;
    }

    const competitionMatch = window.location.pathname.match(/^\/competicoes\/([^/]+)/);

    return competitionMatch ? decodeURIComponent(competitionMatch[1]) : null;
}

function competitionAwareHref(href: string, competitionSlug: string | null): string {
    if (href === '/') {
        return competitionSlug ? `/competicoes/${competitionSlug}` : '/';
    }

    const [path, hash] = href.split('#');

    if (!competitionSlug || !competitionAwarePaths.has(path)) {
        return href;
    }

    const separator = path.includes('?') ? '&' : '?';
    const suffix = hash ? `#${hash}` : '';

    return `${path}${separator}competition=${encodeURIComponent(competitionSlug)}${suffix}`;
}
