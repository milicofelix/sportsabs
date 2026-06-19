import { useEffect, useMemo, useState } from 'react';

const storageKey = 'arena-abs.favorite-teams';
const changeEventName = 'arena-abs:favorites-changed';

function readFavorites(): string[] {
    if (typeof window === 'undefined') {
        return [];
    }

    const stored = window.localStorage.getItem(storageKey);

    if (!stored) {
        return [];
    }

    try {
        const parsed = JSON.parse(stored);

        return Array.isArray(parsed) ? parsed.filter((item): item is string => typeof item === 'string') : [];
    } catch {
        return [];
    }
}

function writeFavorites(slugs: string[]) {
    window.localStorage.setItem(storageKey, JSON.stringify(slugs));
    window.dispatchEvent(new CustomEvent(changeEventName));
}

export function useFavoriteTeams() {
    const [favoriteSlugs, setFavoriteSlugs] = useState<string[]>(readFavorites);

    useEffect(() => {
        const syncFavorites = () => setFavoriteSlugs(readFavorites());

        window.addEventListener(changeEventName, syncFavorites);
        window.addEventListener('storage', syncFavorites);

        return () => {
            window.removeEventListener(changeEventName, syncFavorites);
            window.removeEventListener('storage', syncFavorites);
        };
    }, [favoriteSlugs]);

    return useMemo(() => ({
        favoriteSlugs,
        isFavorite: (slug: string) => favoriteSlugs.includes(slug),
        toggleFavorite: (slug: string) => {
            const current = readFavorites();
            const next = current.includes(slug)
                ? current.filter((item) => item !== slug)
                : [...current, slug];

            writeFavorites(next);
            setFavoriteSlugs(next);
        },
    }), [favoriteSlugs]);
}
