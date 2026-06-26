<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\GameMatch;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GroupStageMatchResetter
{
    public function reset(string $path): int
    {
        $payload = json_decode(file_get_contents($path), true);

        if (! is_array($payload) || ! isset($payload['competition_slug'])) {
            throw new InvalidArgumentException('JSON de jogos invalido para substituicao da fase de grupos.');
        }

        $competition = Competition::query()
            ->where('slug', $payload['competition_slug'])
            ->firstOrFail();

        return DB::transaction(function () use ($competition): int {
            $deleted = GameMatch::query()
                ->where('competition_id', $competition->id)
                ->where('stage', 'group')
                ->delete();

            $competition->teams()
                ->get()
                ->each(function ($team): void {
                    $metadata = $team->metadata ?? [];
                    unset($metadata['standing']);

                    $team->update(['metadata' => $metadata]);
                });

            return $deleted;
        });
    }
}
