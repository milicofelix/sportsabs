export type TeamSummary = {
    name: string;
    slug: string;
    short_name?: string | null;
    flag?: string | null;
    crest_url?: string | null;
    group_name?: string | null;
};

export type MatchSummary = {
    slug: string;
    status: 'scheduled' | 'finished' | string;
    starts_at?: string | null;
    venue?: string | null;
    home_score?: number | null;
    away_score?: number | null;
    home_team: TeamSummary;
    away_team: TeamSummary;
};

export type StandingRow = {
    position: number;
    team: TeamSummary;
    played: number;
    wins: number;
    draws: number;
    losses: number;
    goals_for: number;
    goals_against: number;
    goal_difference: number;
    fair_play_points?: number | null;
    points: number;
    qualification_status?: 'direct' | 'third_qualified' | 'third_risk' | 'outside' | 'eliminated' | string;
    qualification_label?: string;
};

export type TopScorer = {
    player_name: string;
    team: TeamSummary | null;
    goals: number;
};

export type TopAssistant = {
    player_name: string;
    team: TeamSummary | null;
    assists: number;
};

export type CardLeader = {
    player_name: string;
    team: TeamSummary | null;
    yellow_cards: number;
    red_cards: number;
    total: number;
};
