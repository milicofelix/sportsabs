<?php

namespace App\Support;

class SportsDataJsonContract
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'version' => '1.0',
            'sections' => [
                [
                    'title' => 'Raiz do arquivo',
                    'description' => 'O JSON precisa ter tres chaves principais.',
                    'fields' => [
                        ['path' => 'competition', 'type' => 'object', 'required' => true, 'description' => 'Dados gerais da competicao.'],
                        ['path' => 'teams', 'type' => 'array', 'required' => true, 'description' => 'Lista de times participantes. Precisa ter ao menos um time.'],
                        ['path' => 'matches', 'type' => 'array', 'required' => true, 'description' => 'Lista de jogos da competicao. Pode ser vazia.'],
                    ],
                ],
                [
                    'title' => 'competition',
                    'description' => 'Identifica a competicao que sera criada ou atualizada.',
                    'fields' => [
                        ['path' => 'competition.name', 'type' => 'string', 'required' => true, 'description' => 'Nome exibido no app.'],
                        ['path' => 'competition.slug', 'type' => 'string', 'required' => false, 'description' => 'Identificador unico. Se ausente, sera gerado pelo nome.'],
                        ['path' => 'competition.sport', 'type' => 'string', 'required' => false, 'description' => 'Modalidade. Padrao: football.'],
                        ['path' => 'competition.season', 'type' => 'string', 'required' => false, 'description' => 'Temporada ou ano.'],
                        ['path' => 'competition.country', 'type' => 'string', 'required' => false, 'description' => 'Pais ou regiao sede.'],
                        ['path' => 'competition.starts_on', 'type' => 'date', 'required' => false, 'description' => 'Data inicial. Exemplo: 2026-06-11.'],
                        ['path' => 'competition.ends_on', 'type' => 'date', 'required' => false, 'description' => 'Data final. Exemplo: 2026-07-19.'],
                    ],
                ],
                [
                    'title' => 'teams[]',
                    'description' => 'Cada time vira um registro vinculado a competicao.',
                    'fields' => [
                        ['path' => 'teams[].name', 'type' => 'string', 'required' => true, 'description' => 'Nome do time.'],
                        ['path' => 'teams[].slug', 'type' => 'string', 'required' => false, 'description' => 'Identificador usado nos jogos. Se ausente, sera gerado pelo nome.'],
                        ['path' => 'teams[].short_name', 'type' => 'string', 'required' => false, 'description' => 'Sigla curta. Exemplo: BRA.'],
                        ['path' => 'teams[].country_code', 'type' => 'string', 'required' => false, 'description' => 'Codigo de pais com ate 3 letras.'],
                        ['path' => 'teams[].flag', 'type' => 'string', 'required' => false, 'description' => 'Emoji ou simbolo exibido no avatar.'],
                        ['path' => 'teams[].crest_url', 'type' => 'string', 'required' => false, 'description' => 'URL do escudo.'],
                        ['path' => 'teams[].group', 'type' => 'string', 'required' => false, 'description' => 'Grupo ou chave.'],
                        ['path' => 'teams[].coach.name', 'type' => 'string', 'required' => false, 'description' => 'Nome do treinador. Quando informado, entra no elenco como Treinador.'],
                        ['path' => 'teams[].players', 'type' => 'array', 'required' => false, 'description' => 'Elenco do time.'],
                        ['path' => 'teams[].players[].name', 'type' => 'string', 'required' => true, 'description' => 'Nome do jogador quando players for informado.'],
                        ['path' => 'teams[].players[].position', 'type' => 'string', 'required' => false, 'description' => 'Posicao ou setor.'],
                        ['path' => 'teams[].players[].shirt_number', 'type' => 'integer', 'required' => false, 'description' => 'Numero da camisa.'],
                    ],
                ],
                [
                    'title' => 'matches[]',
                    'description' => 'Cada jogo referencia times pelo slug.',
                    'fields' => [
                        ['path' => 'matches[].home_team', 'type' => 'string', 'required' => true, 'description' => 'Slug do mandante. Precisa existir em teams.'],
                        ['path' => 'matches[].away_team', 'type' => 'string', 'required' => true, 'description' => 'Slug do visitante. Precisa existir em teams.'],
                        ['path' => 'matches[].slug', 'type' => 'string', 'required' => false, 'description' => 'Identificador unico do jogo.'],
                        ['path' => 'matches[].stage', 'type' => 'string', 'required' => false, 'description' => 'Fase. Padrao: group.'],
                        ['path' => 'matches[].group', 'type' => 'string', 'required' => false, 'description' => 'Grupo do jogo.'],
                        ['path' => 'matches[].starts_at', 'type' => 'datetime', 'required' => false, 'description' => 'Data e hora. Exemplo: 2026-06-12 20:00:00.'],
                        ['path' => 'matches[].venue', 'type' => 'string', 'required' => false, 'description' => 'Estadio ou local.'],
                        ['path' => 'matches[].status', 'type' => 'string', 'required' => false, 'description' => 'scheduled ou finished. Padrao: scheduled.'],
                        ['path' => 'matches[].score.home', 'type' => 'integer', 'required' => 'finished', 'description' => 'Gols do mandante. Obrigatorio para jogos finished.'],
                        ['path' => 'matches[].score.away', 'type' => 'integer', 'required' => 'finished', 'description' => 'Gols do visitante. Obrigatorio para jogos finished.'],
                        ['path' => 'matches[].stats.possession.home', 'type' => 'integer', 'required' => false, 'description' => 'Posse do mandante.'],
                        ['path' => 'matches[].stats.possession.away', 'type' => 'integer', 'required' => false, 'description' => 'Posse do visitante.'],
                        ['path' => 'matches[].stats.shots.home', 'type' => 'integer', 'required' => false, 'description' => 'Finalizacoes do mandante.'],
                        ['path' => 'matches[].stats.shots.away', 'type' => 'integer', 'required' => false, 'description' => 'Finalizacoes do visitante.'],
                        ['path' => 'matches[].lineups.home', 'type' => 'array', 'required' => false, 'description' => 'Escalacao do mandante.'],
                        ['path' => 'matches[].lineups.away', 'type' => 'array', 'required' => false, 'description' => 'Escalacao do visitante.'],
                    ],
                ],
                [
                    'title' => 'matches[].events[]',
                    'description' => 'Eventos alimentam gols, assistencias e cartoes.',
                    'fields' => [
                        ['path' => 'events[].type', 'type' => 'string', 'required' => true, 'description' => 'Tipo do evento. Exemplos: goal, yellow_card, red_card.'],
                        ['path' => 'events[].minute', 'type' => 'integer', 'required' => false, 'description' => 'Minuto do evento.'],
                        ['path' => 'events[].team', 'type' => 'string', 'required' => false, 'description' => 'Slug do time envolvido.'],
                        ['path' => 'events[].player', 'type' => 'string', 'required' => false, 'description' => 'Nome do jogador principal.'],
                        ['path' => 'events[].assist', 'type' => 'string', 'required' => false, 'description' => 'Nome do jogador que deu assistencia.'],
                    ],
                ],
            ],
            'rules' => [
                'Times nao podem repetir slug dentro da mesma competicao.',
                'Jogos nao podem repetir slug dentro do mesmo arquivo.',
                'home_team e away_team precisam existir na lista teams.',
                'home_team e away_team nao podem ser o mesmo time.',
                'Jogos com status finished precisam informar score.home e score.away.',
                'Scores precisam ser inteiros maiores ou iguais a zero.',
                'Campos extras sao preservados em metadata quando possivel.',
            ],
            'example' => [
                'competition' => [
                    'name' => 'Copa Exemplo',
                    'slug' => 'copa-exemplo',
                    'sport' => 'football',
                    'season' => '2026',
                    'starts_on' => '2026-06-11',
                    'ends_on' => '2026-07-19',
                ],
                'teams' => [
                    [
                        'name' => 'Brasil',
                        'slug' => 'brasil',
                        'short_name' => 'BRA',
                        'group' => 'Grupo A',
                        'coach' => ['name' => 'Treinador Exemplo'],
                        'players' => [
                            ['name' => 'Jogador 1', 'position' => 'Atacantes', 'shirt_number' => 9],
                        ],
                    ],
                    [
                        'name' => 'Japao',
                        'slug' => 'japao',
                        'short_name' => 'JPN',
                        'group' => 'Grupo A',
                    ],
                ],
                'matches' => [
                    [
                        'home_team' => 'brasil',
                        'away_team' => 'japao',
                        'slug' => 'brasil-japao-2026-06-12',
                        'starts_at' => '2026-06-12 20:00:00',
                        'status' => 'finished',
                        'score' => ['home' => 2, 'away' => 1],
                        'events' => [
                            ['type' => 'goal', 'minute' => 22, 'team' => 'brasil', 'player' => 'Jogador 1'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
