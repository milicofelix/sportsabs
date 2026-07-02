<?php

namespace App\Support;

use Illuminate\Support\Arr;

class RosterPlayersPayload
{
    /**
     * @param  array<string, mixed>  $teamData
     * @return array<int, array{name: string, position: ?string, shirt_number: ?int, metadata: array<string, mixed>}>
     */
    public function fromTeamData(array $teamData): array
    {
        $players = [];

        foreach ($teamData['players'] ?? [] as $playerData) {
            $players[] = [
                'name' => $playerData['name'],
                'position' => $playerData['position'] ?? null,
                'shirt_number' => $playerData['shirt_number'] ?? null,
                'metadata' => Arr::except($playerData, ['name', 'position', 'shirt_number']),
            ];
        }

        $coach = $teamData['coach'] ?? null;

        if (is_array($coach) && isset($coach['name']) && is_string($coach['name']) && trim($coach['name']) !== '') {
            $players[] = [
                'name' => trim($coach['name']),
                'position' => 'Treinador',
                'shirt_number' => null,
                'metadata' => [
                    ...Arr::except($coach, ['name']),
                    'source_role' => 'coach',
                ],
            ];
        }

        return $players;
    }
}
