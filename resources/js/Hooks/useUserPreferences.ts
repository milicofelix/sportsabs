import { useEffect, useMemo, useState } from 'react';

export type UserPreferences = {
    defaultCompetition: string;
    matchNotifications: boolean;
    dailyDigest: boolean;
    soundAlerts: boolean;
    compactTables: boolean;
};

const storageKey = 'arena-abs.user-preferences';
const changeEventName = 'arena-abs:preferences-changed';

const defaultPreferences: UserPreferences = {
    defaultCompetition: 'copa-do-mundo-2026',
    matchNotifications: false,
    dailyDigest: true,
    soundAlerts: false,
    compactTables: false,
};

function readPreferences(): UserPreferences {
    if (typeof window === 'undefined') {
        return defaultPreferences;
    }

    const stored = window.localStorage.getItem(storageKey);

    if (!stored) {
        return defaultPreferences;
    }

    try {
        return { ...defaultPreferences, ...JSON.parse(stored) };
    } catch {
        return defaultPreferences;
    }
}

function writePreferences(preferences: UserPreferences) {
    window.localStorage.setItem(storageKey, JSON.stringify(preferences));
    window.dispatchEvent(new CustomEvent(changeEventName));
}

export function useUserPreferences() {
    const [preferences, setPreferences] = useState<UserPreferences>(readPreferences);

    useEffect(() => {
        const syncPreferences = () => setPreferences(readPreferences());

        window.addEventListener(changeEventName, syncPreferences);
        window.addEventListener('storage', syncPreferences);

        return () => {
            window.removeEventListener(changeEventName, syncPreferences);
            window.removeEventListener('storage', syncPreferences);
        };
    }, []);

    return useMemo(() => ({
        preferences,
        updatePreference: <Key extends keyof UserPreferences>(key: Key, value: UserPreferences[Key]) => {
            const next = { ...readPreferences(), [key]: value };
            writePreferences(next);
            setPreferences(next);
        },
        resetPreferences: () => {
            writePreferences(defaultPreferences);
            setPreferences(defaultPreferences);
        },
    }), [preferences]);
}
