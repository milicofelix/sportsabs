import { Head } from '@inertiajs/react';
import { CheckCircle2, CircleDashed, Goal, Shield, Trophy, type LucideIcon } from 'lucide-react';
import { AppShell } from '../Components/AppShell';
import { FavoriteTeamButton } from '../Components/FavoriteTeamButton';
import { MatchRow } from '../Components/MatchRow';
import { TeamAvatar } from '../Components/TeamAvatar';
import type { MatchSummary } from '../types';

type Props = {
    competition: { name: string; slug: string; country?: string | null };
    team: {
        name: string;
        slug: string;
        flag?: string | null;
        crest_url?: string | null;
        group_name?: string | null;
        standing: {
            position: number;
            played: number;
            wins: number;
            draws: number;
            losses: number;
            goal_difference: number;
            points: number;
        };
        players: Record<string, { name: string; shirt_number?: number | null }[]>;
    };
    matches: MatchSummary[];
};

export default function Team({ competition, team, matches }: Props) {
    return (
        <AppShell competitionCountry={competition.country} competitionName={competition.name}>
            <Head title={team.name} />

            <section className="mb-5 rounded-lg bg-white p-5 text-[#101820] shadow-sm ring-1 ring-black/8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-sm font-bold uppercase text-[#e33d35]">{team.group_name}</p>
                        <h1 className="mt-2 flex items-center gap-3 text-3xl font-black">
                            <TeamAvatar team={team} size="lg" variant="light" />
                            {team.name}
                        </h1>
                    </div>
                    <FavoriteTeamButton teamSlug={team.slug} />
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <Stat label="Posicao" value={`${team.standing.position}o`} icon={Trophy} />
                        <Stat label="Pontos" value={team.standing.points} icon={Shield} />
                        <Stat label="Saldo" value={team.standing.goal_difference > 0 ? `+${team.standing.goal_difference}` : team.standing.goal_difference} icon={Goal} />
                    </div>
                </div>
            </section>

            <section className="grid gap-5 lg:grid-cols-[0.9fr_1.1fr]">
                <div className="rounded-lg bg-white text-[#101820] shadow-sm ring-1 ring-black/8">
                    <h2 className="border-b border-black/8 px-4 py-3 text-base font-black">Resumo</h2>
                    <dl className="grid grid-cols-2 gap-px bg-black/8 text-sm">
                        {[
                            ['Jogos', team.standing.played],
                            ['Vitorias', team.standing.wins],
                            ['Empates', team.standing.draws],
                            ['Derrotas', team.standing.losses],
                        ].map(([label, value]) => (
                            <div key={label} className="bg-white p-4 text-[#101820]">
                                <dt className="text-xs font-bold uppercase text-[#66736a]">{label}</dt>
                                <dd className="mt-1 text-2xl font-black">{value}</dd>
                            </div>
                        ))}
                    </dl>
                    <h2 className="border-b border-t border-black/8 px-4 py-3 text-base font-black">Ultimos jogos</h2>
                    <div>
                        {matches.map((match) => (
                            <MatchRow key={match.slug} match={match} />
                        ))}
                    </div>
                </div>

                <div className="rounded-lg bg-white text-[#101820] shadow-sm ring-1 ring-black/8">
                    <h2 className="border-b border-black/8 px-4 py-3 text-base font-black">Elenco</h2>
                    <div className="grid gap-px bg-black/8 sm:grid-cols-2">
                        {Object.entries(team.players).map(([position, players]) => (
                            <div key={position} className="bg-white p-4 text-[#101820]">
                                <h3 className="mb-3 text-sm font-black text-[#0f8b8d]">{position}</h3>
                                <ul className="space-y-2">
                                    {players.map((player) => (
                                        <li key={player.name} className="flex items-center justify-between gap-3 text-sm">
                                            <span className="flex min-w-0 items-center gap-2 font-semibold">
                                                {player.shirt_number ? <CheckCircle2 className="h-4 w-4 text-[#4d9f4a]" /> : <CircleDashed className="h-4 w-4 text-[#66736a]" />}
                                                <span className="truncate">{player.name}</span>
                                            </span>
                                            {player.shirt_number && <span className="font-black text-[#66736a]">{player.shirt_number}</span>}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                </div>
            </section>
        </AppShell>
    );
}

function Stat({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: string | number }) {
    return (
        <div className="min-w-28 rounded-md border border-black/8 bg-[#f6faf7] p-3 text-[#101820]">
            <Icon className="mb-2 h-5 w-5 text-[#e33d35]" />
            <span className="block text-xs font-bold uppercase text-[#66736a]">{label}</span>
            <strong className="block text-xl font-black">{value}</strong>
        </div>
    );
}
