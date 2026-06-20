<?php

namespace App\Support;

use InvalidArgumentException;

class SportsDataImportSourceCatalog
{
    /**
     * @return array<int, array<string, string>>
     */
    public function all(): array
    {
        return [
            [
                'key' => 'world-cup-2026-demo',
                'label' => 'Copa do Mundo 2026',
                'path' => 'database/data/world-cup-2026-demo.json',
                'description' => 'Base demonstrativa local para evoluir as telas e regras do Arena ABS.',
                'status' => 'Demo local',
            ],
            [
                'key' => 'brasileirao-serie-a-demo',
                'label' => 'Brasileirao Serie A',
                'path' => 'database/data/brasileirao-serie-a-demo.json',
                'description' => 'Base demonstrativa local para testar multiplas competicoes.',
                'status' => 'Demo local',
            ],
        ];
    }

    public function pathFor(string $key): string
    {
        foreach ($this->all() as $source) {
            if ($source['key'] === $key) {
                return base_path($source['path']);
            }
        }

        throw new InvalidArgumentException('Fonte de importacao nao permitida.');
    }
}
