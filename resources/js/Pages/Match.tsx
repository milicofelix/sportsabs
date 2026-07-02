import { Head } from '@inertiajs/react';
import { CalendarDays, Goal, MapPin, Users } from 'lucide-react';
import { AppShell } from '../Components/AppShell';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { TeamSummary } from '../types';

type Props = {
    competition: { name: string; slug: string; country?: string | null };
    match: {
        slug: string;
        status: string;
        starts_at?: string | null;
        venue?: string | null;
        home_score?: number | null;
        away_score?: number | null;
        home_possession?: number | null;
        away_possession?: number | null;
        home_shots?: number | null;
        away_shots?: number | null;
        lineups?: { home?: string[]; away?: string[] } | null;
        home_team: TeamSummary;
        away_team: TeamSummary;
        events: {
            type: string;
            minute?: number | null;
            player_name?: string | null;
            team?: TeamSummary | null;
            metadata?: { assist?: string } | null;
        }[];
    };
};

export default function Match({ competition, match }: Props) {
    const title = `${match.home_team.name} x ${match.away_team.name}`;

    return (
        <AppShell competitionCountry={competition.country} competitionName={competition.name}>
            <Head title={title} />

            <section className="mb-5 rounded-lg bg-white p-5 text-[#101820] shadow-sm ring-1 ring-black/8">
                <div className="grid items-center gap-5 md:grid-cols-[1fr_auto_1fr]">
                    <TeamBlock team={match.home_team} align="right" />
                    <div className="mx-auto grid min-w-32 place-items-center rounded-lg bg-[#101820] px-5 py-4 text-white">
                        <span className="text-3xl font-black">
                            {match.status === 'finished' ? `${match.home_score} x ${match.away_score}` : 'x'}
                        </span>
                        <span className="mt-1 text-xs font-bold uppercase text-white/60">{match.status === 'finished' ? 'Final' : formatDate(match.starts_at)}</span>
                    </div>
                    <TeamBlock team={match.away_team} align="left" />
                </div>
                <div className="mt-5 flex flex-wrap justify-center gap-3 text-sm font-semibold text-[#66736a]">
                    <span className="flex items-center gap-2">
                        <CalendarDays className="h-4 w-4" />
                        {formatDate(match.starts_at)}
                    </span>
                    {match.venue && (
                        <span className="flex items-center gap-2">
                            <MapPin className="h-4 w-4" />
                            {match.venue}
                        </span>
                    )}
                </div>
            </section>

            <section className="grid gap-5 lg:grid-cols-[0.9fr_1.1fr]">
                <div className="rounded-lg bg-white text-[#101820] shadow-sm ring-1 ring-black/8">
                    <h2 className="flex items-center gap-2 border-b border-black/8 px-4 py-3 text-base font-black">
                        <Goal className="h-5 w-5 text-[#e33d35]" />
                        Eventos
                    </h2>
                    <div className="divide-y divide-black/8">
                        {match.events.length ? match.events.map((event) => (
                            <div key={`${event.minute}-${event.player_name}`} className="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                                <span className="font-bold">
                                    {eventLabel(event.type)} {event.player_name}
                                    {event.type === 'goal' && event.metadata?.assist && (
                                        <span className="ml-2 font-medium text-[#66736a]">assist. {event.metadata.assist}</span>
                                    )}
                                </span>
                                <span className="font-black text-[#66736a]">{event.minute}'</span>
                            </div>
                        )) : (
                            <p className="px-4 py-6 text-sm font-semibold text-[#66736a]">Eventos ainda nao registrados.</p>
                        )}
                    </div>

                    <h2 className="border-b border-t border-black/8 px-4 py-3 text-base font-black">Estatisticas</h2>
                    <div className="space-y-4 p-4">
                        <Bar label="Posse de bola" home={match.home_possession} away={match.away_possession} suffix="%" />
                        <Bar label="Finalizacoes" home={match.home_shots} away={match.away_shots} />
                    </div>
                </div>

                <div className="rounded-lg bg-white text-[#101820] shadow-sm ring-1 ring-black/8">
                    <h2 className="flex items-center gap-2 border-b border-black/8 px-4 py-3 text-base font-black">
                        <Users className="h-5 w-5 text-[#0f8b8d]" />
                        Escalacoes
                    </h2>
                    <div className="grid gap-px bg-black/8 sm:grid-cols-2">
                        <Lineup title={match.home_team.name} players={match.lineups?.home ?? []} />
                        <Lineup title={match.away_team.name} players={match.lineups?.away ?? []} />
                    </div>
                </div>
            </section>
        </AppShell>
    );
}

function eventLabel(type: string) {
    const labels: Record<string, string> = {
        goal: 'Gol',
        yellow_card: 'Cartao amarelo',
        red_card: 'Cartao vermelho',
    };

    return labels[type] ?? type;
}

function TeamBlock({ team, align }: { team: TeamSummary; align: 'left' | 'right' }) {
    return (
        <div className={align === 'right' ? 'text-center md:text-right' : 'text-center md:text-left'}>
            <span className={`flex ${align === 'right' ? 'justify-center md:justify-end' : 'justify-center md:justify-start'}`}>
                <TeamAvatar team={team} size="lg" variant="light" />
            </span>
            <h1 className="mt-2 text-2xl font-black">{team.name}</h1>
        </div>
    );
}

function Bar({ label, home, away, suffix = '' }: { label: string; home?: number | null; away?: number | null; suffix?: string }) {
    const total = (home ?? 0) + (away ?? 0);
    const homeWidth = total > 0 ? ((home ?? 0) / total) * 100 : 50;

    return (
        <div>
            <div className="mb-2 flex items-center justify-between text-sm font-black">
                <span>{home ?? '-'}</span>
                <span className="text-xs uppercase text-[#66736a]">{label}</span>
                <span>{away ?? '-'}</span>
            </div>
            <div className="grid h-3 overflow-hidden rounded-sm bg-[#dfe7df]" style={{ gridTemplateColumns: `${homeWidth}% 1fr` }}>
                <span className="bg-[#e33d35]" />
                <span className="bg-[#0f8b8d]" />
            </div>
            {suffix && <div className="sr-only">{suffix}</div>}
        </div>
    );
}

function Lineup({ title, players }: { title: string; players: string[] }) {
    return (
        <div className="bg-white p-4 text-[#101820]">
            <h3 className="mb-3 text-sm font-black text-[#334139]">{title}</h3>
            <ul className="space-y-2">
                {players.length ? players.map((player) => (
                    <li key={player} className="rounded-md bg-[#f6faf7] px-3 py-2 text-sm font-semibold text-[#101820]">
                        {player}
                    </li>
                )) : (
                    <li className="text-sm font-semibold text-[#66736a]">Escalacao pendente</li>
                )}
            </ul>
        </div>
    );
}

function formatDate(value?: string | null) {
    if (!value) {
        return 'Data a definir';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        month: 'short',
    }).format(new Date(value));
}
