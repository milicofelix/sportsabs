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
                'key' => 'world-cup-2026-fifa-snapshot',
                'label' => 'Copa do Mundo 2026',
                'path' => 'database/data/world-cup-2026-fifa-snapshot.json',
                'description' => 'Base da Copa do Mundo 2026 com 48 selecoes, grupos, jogos anteriores e proximos jogos disponiveis.',
                'status' => 'Atual',
            ],
            [
                'key' => 'world-cup-2022',
                'label' => 'Copa do Mundo 2022',
                'path' => 'database/data/world-cup-2022.json',
                'description' => 'Base historica do Catar 2022 com 32 selecoes, grupos, 64 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-2018',
                'label' => 'Copa do Mundo 2018',
                'path' => 'database/data/world-cup-2018.json',
                'description' => 'Base historica da Russia 2018 com 32 selecoes, grupos, 64 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-2014',
                'label' => 'Copa do Mundo 2014',
                'path' => 'database/data/world-cup-2014.json',
                'description' => 'Base historica do Brasil 2014 com 32 selecoes, grupos, 64 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-2010',
                'label' => 'Copa do Mundo 2010',
                'path' => 'database/data/world-cup-2010.json',
                'description' => 'Base historica da Africa do Sul 2010 com 32 selecoes, grupos, 64 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-2006',
                'label' => 'Copa do Mundo 2006',
                'path' => 'database/data/world-cup-2006.json',
                'description' => 'Base historica da Alemanha 2006 com 32 selecoes, grupos, 64 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-2002',
                'label' => 'Copa do Mundo 2002',
                'path' => 'database/data/world-cup-2002.json',
                'description' => 'Base historica da Coreia do Sul e Japao 2002 com 32 selecoes, grupos, 64 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-1998',
                'label' => 'Copa do Mundo 1998',
                'path' => 'database/data/world-cup-1998.json',
                'description' => 'Base historica da Franca 1998 com 32 selecoes, grupos, 64 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-1994',
                'label' => 'Copa do Mundo 1994',
                'path' => 'database/data/world-cup-1994.json',
                'description' => 'Base historica dos Estados Unidos 1994 com 24 selecoes, grupos, 52 jogos, placares, estadios, fases e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
            [
                'key' => 'world-cup-1990',
                'label' => 'Copa do Mundo 1990',
                'path' => 'database/data/world-cup-1990.json',
                'description' => 'Base historica da Italia 1990 com 24 selecoes, grupos, 52 jogos, vitoria valendo 2 pontos e decisoes por penaltis em metadata.',
                'status' => 'Historico',
            ],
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
