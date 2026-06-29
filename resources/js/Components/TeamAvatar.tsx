import type { TeamSummary } from '../types';

type Props = {
    team: Pick<TeamSummary, 'name' | 'flag' | 'crest_url'> & { country_code?: string | null; slug?: string | null };
    size?: 'sm' | 'md' | 'lg';
    variant?: 'dark' | 'light';
};

const sizes = {
    sm: 'h-9 w-9 text-lg',
    md: 'h-10 w-10 text-2xl',
    lg: 'h-14 w-14 text-4xl',
};

export function TeamAvatar({ team, size = 'md', variant = 'dark' }: Props) {
    const surface = variant === 'dark' ? 'bg-white/10 ring-white/10' : 'bg-[#eef3ef] ring-black/8';
    const flag = normalizedFlag(team);

    return (
        <span className={`grid shrink-0 place-items-center overflow-hidden rounded-md ring-1 ${surface} ${sizes[size]}`}>
            {team.crest_url ? (
                <img alt={`${team.name} escudo`} className="h-full w-full object-contain p-1.5" src={team.crest_url} />
            ) : (
                <span aria-hidden="true">{flag ?? team.name.slice(0, 2).toUpperCase()}</span>
            )}
        </span>
    );
}

function normalizedFlag(team: Props['team']) {
    const key = (team.slug ?? team.country_code ?? '').toLowerCase();

    if (key === 'inglaterra' || key === 'eng') {
        return '🏴󠁧󠁢󠁥󠁮󠁧󠁿';
    }

    if (key === 'escocia' || key === 'sco') {
        return '🏴󠁧󠁢󠁳󠁣󠁴󠁿';
    }

    if (key === 'pais-de-gales' || key === 'wal') {
        return '🏴󠁧󠁢󠁷󠁬󠁳󠁿';
    }

    return team.flag;
}
