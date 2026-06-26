<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\GameMatch;
use Illuminate\Support\Collection;

class GroupAnalysisAgent
{
    public function __construct(
        private readonly StandingsPayload $standingsPayload,
    ) {}

    public function forCompetition(Competition $competition): array
    {
        $standings = $this->standingsPayload->forCompetition($competition);
        $remainingMatches = $competition->matches()
            ->where('stage', 'group')
            ->where('status', '!=', 'finished')
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (GameMatch $match) => $match->group_name ?: 'Geral');

        return collect($standings)
            ->map(fn (array $rows, string $groupName) => $this->analyzeGroup($groupName, $rows, $remainingMatches->get($groupName, collect())))
            ->values()
            ->all();
    }

    private function analyzeGroup(string $groupName, array $rows, Collection $remainingMatches): array
    {
        $leader = $rows[0] ?? null;
        $second = $rows[1] ?? null;
        $third = $rows[2] ?? null;
        $thirdPoints = $third['points'] ?? 0;
        $leaderConfirmed = $this->isGroupWinnerConfirmed($leader, collect($rows));
        $contenders = collect($rows)
            ->filter(fn (array $row) => $this->maxPoints($row) >= $thirdPoints && ($row['qualification_status'] ?? null) !== 'eliminated')
            ->values();
        $eliminated = collect($rows)
            ->filter(fn (array $row) => ($row['qualification_status'] ?? null) === 'eliminated')
            ->values();
        $decisiveMatch = $this->decisiveMatch($remainingMatches, $contenders);

        return [
            'group' => $groupName,
            'headline' => $this->headline($leader, $second, $third, $contenders, $eliminated, $leaderConfirmed),
            'summary' => $this->summary($groupName, $leader, $second, $third, $contenders, $eliminated, $decisiveMatch, $remainingMatches, $leaderConfirmed),
            'tone' => $this->tone($contenders, $eliminated, $leaderConfirmed),
            'leader_confirmed' => $leaderConfirmed,
            'standings' => $rows,
            'teams' => collect($rows)->map(fn (array $row) => [
                'team' => $row['team'],
                'points' => $row['points'],
                'goal_difference' => $row['goal_difference'],
                'max_points' => $this->maxPoints($row),
                'status' => $this->teamStatus($row, $leaderConfirmed),
                'qualification_status' => $row['qualification_status'] ?? 'outside',
            ])->all(),
            'remaining_matches' => $remainingMatches->map(fn (GameMatch $match) => [
                'slug' => $match->slug,
                'starts_at' => DateTimePayload::local($match->starts_at),
                'home_team' => $this->teamPayload($match->homeTeam),
                'away_team' => $this->teamPayload($match->awayTeam),
            ])->values()->all(),
            'insights' => $this->insights($leader, $second, $third, $contenders, $eliminated, $decisiveMatch, $leaderConfirmed),
        ];
    }

    private function headline(?array $leader, ?array $second, ?array $third, Collection $contenders, Collection $eliminated, bool $leaderConfirmed): string
    {
        if (! $leader || ! $second) {
            return 'Grupo ainda sem leitura suficiente';
        }

        if ($leaderConfirmed) {
            return "{$leader['team']['name']} ja esta confirmado em primeiro; as demais vagas seguem em disputa";
        }

        if ($contenders->count() >= 3) {
            return "{$leader['team']['name']}, {$second['team']['name']} e {$third['team']['name']} estao na zona de classificacao";
        }

        if ($eliminated->count() > 0) {
            return "{$leader['team']['name']}, {$second['team']['name']} e {$third['team']['name']} controlam a zona de classificacao";
        }

        return "Disputa aberta no topo do grupo";
    }

    private function summary(string $groupName, ?array $leader, ?array $second, ?array $third, Collection $contenders, Collection $eliminated, ?GameMatch $decisiveMatch, Collection $remainingMatches, bool $leaderConfirmed): string
    {
        if (! $leader || ! $second || ! $third) {
            return "{$groupName} ainda precisa de mais dados para uma analise consistente.";
        }

        $parts = [];
        $leaderAdvantage = $leader['goal_difference'] === $second['goal_difference']
            ? 'leva vantagem pelos criterios atuais da tabela'
            : 'leva vantagem pelo saldo de gols';

        if ($leaderConfirmed) {
            $parts[] = "{$leader['team']['name']} ja esta matematicamente confirmado em primeiro lugar do {$groupName} e aparece no mata-mata aguardando adversario.";
            $parts[] = "{$second['team']['name']} esta na zona direta, enquanto {$third['team']['name']} briga pelo indice tecnico dos melhores terceiros.";
        } elseif ($contenders->count() >= 3 && $third) {
            $parts[] = "A classificacao esta bem disputada: {$leader['team']['name']} e {$second['team']['name']} ocupam as vagas diretas, enquanto {$third['team']['name']} aparece na corrida pelo indice tecnico.";
        } else {
            $parts[] = "{$leader['team']['name']} lidera o {$groupName}, {$second['team']['name']} ocupa a segunda posicao e {$third['team']['name']} fecha a zona de classificacao no momento.";
        }

        if (! $leaderConfirmed) {
            $parts[] = "Hoje, {$leader['team']['name']} {$leaderAdvantage}, com {$leader['points']} pontos e saldo ".($leader['goal_difference'] > 0 ? '+'.$leader['goal_difference'] : $leader['goal_difference']).'.';
        }

        if ($decisiveMatch) {
            $parts[] = "{$decisiveMatch->homeTeam->name} e {$decisiveMatch->awayTeam->name} fazem confronto direto que pode mudar a zona de classificacao.";
        } elseif ($remainingMatches->isNotEmpty()) {
            $match = $remainingMatches->first();
            $parts[] = "O proximo jogo relevante e {$match->homeTeam->name} contra {$match->awayTeam->name}.";
        }

        if ($eliminated->isNotEmpty()) {
            $names = $eliminated->pluck('team.name')->join(', ', ' e ');
            $parts[] = "{$names} aparece em situacao de eliminacao.";
        }

        return implode(' ', $parts);
    }

    private function insights(?array $leader, ?array $second, ?array $third, Collection $contenders, Collection $eliminated, ?GameMatch $decisiveMatch, bool $leaderConfirmed): array
    {
        return array_values(array_filter([
            $leaderConfirmed && $leader ? "{$leader['team']['name']} ja esta confirmado em primeiro lugar." : null,
            $leader ? "{$leader['team']['name']} tem {$leader['points']} pontos e saldo ".($leader['goal_difference'] > 0 ? '+'.$leader['goal_difference'] : $leader['goal_difference']).'.' : null,
            ! $leaderConfirmed && $third ? "{$third['team']['name']} ocupa a zona de indice tecnico no momento." : null,
            $leaderConfirmed && $third ? "{$third['team']['name']} ainda mira consolidar vaga pelo indice tecnico." : null,
            $decisiveMatch ? "Confronto direto: {$decisiveMatch->homeTeam->name} x {$decisiveMatch->awayTeam->name}." : null,
            $eliminated->isNotEmpty() ? 'Ha time fora da zona de classificacao ao mata-mata.' : null,
        ]));
    }

    private function decisiveMatch(Collection $remainingMatches, Collection $contenders): ?GameMatch
    {
        $contenderSlugs = $contenders->pluck('team.slug')->all();

        return $remainingMatches->first(function (GameMatch $match) use ($contenderSlugs) {
            return in_array($match->homeTeam->slug, $contenderSlugs, true)
                && in_array($match->awayTeam->slug, $contenderSlugs, true);
        });
    }

    private function teamStatus(array $row, bool $leaderConfirmed): string
    {
        if ($leaderConfirmed && $row['position'] === 1) {
            return '1º confirmado';
        }

        return $row['qualification_label'] ?? match ($row['qualification_status'] ?? 'outside') {
            'direct' => 'Classifica',
            'third_qualified' => 'Índice técnico',
            'third_risk' => '3º em risco',
            'eliminated' => 'Eliminado',
            default => 'Fora da zona',
        };
    }

    private function maxPoints(array $row): int
    {
        return $row['points'] + max(3 - $row['played'], 0) * 3;
    }

    private function tone(Collection $contenders, Collection $eliminated, bool $leaderConfirmed): string
    {
        if ($leaderConfirmed) {
            return 'confirmado';
        }

        if ($contenders->count() >= 3) {
            return 'disputa';
        }

        return $eliminated->isNotEmpty() ? 'definindo' : 'aberto';
    }

    private function isGroupWinnerConfirmed(?array $leader, Collection $rows): bool
    {
        if (! $leader) {
            return false;
        }

        if (($leader['played'] ?? 0) >= 3) {
            return true;
        }

        return $rows
            ->reject(fn (array $row) => $row['team']['slug'] === $leader['team']['slug'])
            ->every(fn (array $row) => $this->maxPoints($row) < $leader['points']);
    }

    private function teamPayload($team): array
    {
        return [
            'name' => $team->name,
            'slug' => $team->slug,
            'short_name' => $team->short_name,
            'flag' => $team->flag,
            'crest_url' => $team->crest_url,
            'group_name' => $team->group_name,
        ];
    }
}
