import { Star } from 'lucide-react';
import { useFavoriteTeams } from '../Hooks/useFavoriteTeams';

type Props = {
    teamSlug: string;
    label?: string;
    variant?: 'icon' | 'button';
};

export function FavoriteTeamButton({ teamSlug, label = 'Favoritar', variant = 'button' }: Props) {
    const { isFavorite, toggleFavorite } = useFavoriteTeams();
    const active = isFavorite(teamSlug);

    if (variant === 'icon') {
        return (
            <button
                aria-label={active ? 'Remover dos favoritos' : 'Adicionar aos favoritos'}
                className={`grid h-9 w-9 place-items-center rounded-md border transition ${
                    active ? 'border-[#29c65f]/60 bg-[#29c65f]/18 text-[#29c65f]' : 'border-white/10 bg-white/5 text-white/48 hover:text-white'
                }`}
                onClick={(event) => {
                    event.preventDefault();
                    toggleFavorite(teamSlug);
                }}
                type="button"
            >
                <Star className={`h-4 w-4 ${active ? 'fill-current' : ''}`} />
            </button>
        );
    }

    return (
        <button
            className={`inline-flex h-11 items-center gap-2 rounded-md px-4 text-sm font-black transition ${
                active ? 'bg-[#29c65f] text-white' : 'bg-[#101820] text-white hover:bg-[#182635]'
            }`}
            onClick={() => toggleFavorite(teamSlug)}
            type="button"
        >
            <Star className={`h-4 w-4 ${active ? 'fill-current' : ''}`} />
            {active ? 'Favorito' : label}
        </button>
    );
}
