import { Link } from '@inertiajs/react';
import { Clock3, MapPin } from 'lucide-react';
import type { MatchSummary } from '../types';

type Props = {
    match: MatchSummary;
};

export function MatchRow({ match }: Props) {
    const isFinished = match.status === 'finished';

    return (
        <Link
            href={`/jogos/${match.slug}`}
            className="grid grid-cols-[1fr_auto_1fr] items-center gap-3 border-b border-black/8 px-4 py-3 text-[#101820] transition last:border-b-0 hover:bg-[#f6faf7]"
        >
            <span className="min-w-0 text-right">
                <span className="block truncate text-sm font-bold">
                    {match.home_team.flag} {match.home_team.name}
                </span>
            </span>
            <span className="grid min-w-16 place-items-center rounded-md bg-[#101820] px-3 py-2 text-sm font-bold text-white">
                {isFinished ? `${match.home_score} x ${match.away_score}` : formatTime(match.starts_at)}
            </span>
            <span className="min-w-0">
                <span className="block truncate text-sm font-bold">
                    {match.away_team.flag} {match.away_team.name}
                </span>
                {match.venue && (
                    <span className="mt-1 flex items-center gap-1 text-xs font-medium text-[#66736a]">
                        {isFinished ? <MapPin className="h-3 w-3" /> : <Clock3 className="h-3 w-3" />}
                        {isFinished ? match.venue : formatDate(match.starts_at)}
                    </span>
                )}
            </span>
        </Link>
    );
}

function formatDate(value?: string | null) {
    if (!value) {
        return 'A definir';
    }

    return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' }).format(new Date(value));
}

function formatTime(value?: string | null) {
    if (!value) {
        return 'TBD';
    }

    return new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' }).format(new Date(value));
}
