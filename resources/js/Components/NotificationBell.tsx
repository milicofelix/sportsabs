import { Link, usePage } from '@inertiajs/react';
import { Bell, CalendarDays, CheckCheck, Settings } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { useUserPreferences } from '../Hooks/useUserPreferences';
import type { MatchSummary } from '../types';

type NotificationItem = {
    id: string;
    type: 'upcoming' | 'result' | string;
    title: string;
    description: string;
    href: string;
    match: MatchSummary;
};

type NotificationFeed = {
    competition?: {
        name: string;
        slug: string;
    } | null;
    items: NotificationItem[];
};

type SharedProps = {
    notificationFeed?: NotificationFeed;
};

const readStorageKey = 'arena-abs.read-notifications';

function readIds(): string[] {
    if (typeof window === 'undefined') {
        return [];
    }

    try {
        const parsed = JSON.parse(window.localStorage.getItem(readStorageKey) ?? '[]');

        return Array.isArray(parsed) ? parsed.filter((item): item is string => typeof item === 'string') : [];
    } catch {
        return [];
    }
}

function writeIds(ids: string[]) {
    window.localStorage.setItem(readStorageKey, JSON.stringify([...new Set(ids)].slice(-120)));
}

export function NotificationBell() {
    const { notificationFeed } = usePage<SharedProps>().props;
    const { preferences, updatePreference } = useUserPreferences();
    const [open, setOpen] = useState(false);
    const [readNotificationIds, setReadNotificationIds] = useState<string[]>(readIds);
    const containerRef = useRef<HTMLDivElement | null>(null);
    const items = notificationFeed?.items ?? [];
    const unreadItems = useMemo(
        () => items.filter((item) => !readNotificationIds.includes(item.id)),
        [items, readNotificationIds],
    );
    const visibleCount = preferences.matchNotifications ? unreadItems.length : 0;

    useEffect(() => {
        const onStorage = () => setReadNotificationIds(readIds());

        window.addEventListener('storage', onStorage);

        return () => window.removeEventListener('storage', onStorage);
    }, []);

    useEffect(() => {
        const closeOnOutsideClick = (event: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        window.addEventListener('mousedown', closeOnOutsideClick);

        return () => window.removeEventListener('mousedown', closeOnOutsideClick);
    }, []);

    const markAllAsRead = () => {
        const next = [...readNotificationIds, ...items.map((item) => item.id)];

        writeIds(next);
        setReadNotificationIds([...new Set(next)]);
    };

    const markAsRead = (id: string) => {
        const next = [...readNotificationIds, id];

        writeIds(next);
        setReadNotificationIds([...new Set(next)]);
    };

    const enableNotifications = () => updatePreference('matchNotifications', true);

    return (
        <div className="relative hidden sm:block" ref={containerRef}>
            <button
                aria-expanded={open}
                aria-label="Notificacoes"
                className="relative grid h-12 w-12 place-items-center rounded-full border border-white/12 bg-white/5 transition hover:border-[#29c65f]/60 hover:text-[#29c65f]"
                onClick={() => setOpen((current) => !current)}
                type="button"
            >
                <Bell className="h-5 w-5" />
                {visibleCount > 0 && (
                    <span className="absolute right-1 top-1 grid h-5 min-w-5 place-items-center rounded-full bg-[#29c65f] px-1 text-[10px] font-black text-white">
                        {visibleCount > 9 ? '9+' : visibleCount}
                    </span>
                )}
            </button>

            {open && (
                <div className="absolute right-0 top-14 z-50 w-[min(92vw,380px)] overflow-hidden rounded-lg border border-white/10 bg-[#0b141d] text-white shadow-2xl shadow-black/35">
                    <header className="flex items-start justify-between gap-3 border-b border-white/10 p-4">
                        <div>
                            <p className="text-xs font-black uppercase text-[#29c65f]">Central de alertas</p>
                            <h2 className="mt-1 text-base font-black">{notificationFeed?.competition?.name ?? 'Arena ABS'}</h2>
                        </div>
                        <button
                            className="inline-flex h-8 items-center gap-2 rounded-md border border-white/10 px-3 text-[11px] font-black text-white/70 transition hover:border-[#29c65f]/50 hover:text-white"
                            onClick={markAllAsRead}
                            type="button"
                        >
                            <CheckCheck className="h-3.5 w-3.5" />
                            Lidas
                        </button>
                    </header>

                    {!preferences.matchNotifications && (
                        <div className="border-b border-white/10 bg-[#29c65f]/10 p-4">
                            <p className="text-sm font-semibold leading-5 text-white/76">Ative os alertas para priorizar jogos e resultados no sino.</p>
                            <button
                                className="mt-3 inline-flex h-9 items-center rounded-md bg-[#29c65f] px-4 text-xs font-black text-white"
                                onClick={enableNotifications}
                                type="button"
                            >
                                Ativar notificacoes
                            </button>
                        </div>
                    )}

                    <div className="max-h-[390px] overflow-y-auto">
                        {items.length ? (
                            items.map((item) => (
                                <Link
                                    className="grid grid-cols-[auto_1fr] gap-3 border-b border-white/8 p-4 text-white transition last:border-0 hover:bg-white/6"
                                    href={item.href}
                                    key={item.id}
                                    onClick={() => {
                                        markAsRead(item.id);
                                        setOpen(false);
                                    }}
                                >
                                    <span className={`mt-1 grid h-9 w-9 place-items-center rounded-md ${item.type === 'upcoming' ? 'bg-sky-400/12 text-sky-300' : 'bg-[#29c65f]/12 text-[#29c65f]'}`}>
                                        <CalendarDays className="h-4 w-4" />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="flex items-center gap-2">
                                            {!readNotificationIds.includes(item.id) && <span className="h-2 w-2 rounded-full bg-[#29c65f]" />}
                                            <span className="truncate text-sm font-black">{item.title}</span>
                                        </span>
                                        <span className="mt-1 block text-xs font-semibold text-white/52">{item.description} · {formatDate(item.match.starts_at)}</span>
                                    </span>
                                </Link>
                            ))
                        ) : (
                            <div className="p-5 text-sm font-semibold leading-6 text-white/58">
                                Nenhum alerta disponivel para esta competicao no momento.
                            </div>
                        )}
                    </div>

                    <footer className="flex items-center justify-between gap-3 border-t border-white/10 p-3">
                        <Link className="inline-flex h-9 items-center gap-2 rounded-md px-3 text-xs font-black text-white/70 transition hover:bg-white/7 hover:text-white" href="/configuracoes">
                            <Settings className="h-4 w-4" />
                            Preferencias
                        </Link>
                        <Link className="inline-flex h-9 items-center rounded-md bg-white/6 px-3 text-xs font-black text-white transition hover:bg-white/10" href="/perfil">
                            Ver perfil
                        </Link>
                    </footer>
                </div>
            )}
        </div>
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
