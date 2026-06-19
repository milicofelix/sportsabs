<?php

namespace App\Support;

use Illuminate\Support\Collection;

class NewsFeed
{
    public function all(?string $competition = null, ?string $category = null): Collection
    {
        return collect($this->items())
            ->when($competition, fn (Collection $items) => $items->where('competition_slug', $competition))
            ->when($category, fn (Collection $items) => $items->where('category', $category))
            ->values();
    }

    public function categories(): array
    {
        return collect($this->items())
            ->pluck('category')
            ->unique()
            ->values()
            ->all();
    }

    public function search(string $query): Collection
    {
        $term = mb_strtolower($query);

        return collect($this->items())
            ->filter(fn (array $item) => str_contains(mb_strtolower($item['title']), $term)
                || str_contains(mb_strtolower($item['summary']), $term)
                || str_contains(mb_strtolower($item['competition']), $term)
                || str_contains(mb_strtolower($item['category']), $term))
            ->values();
    }

    private function items(): array
    {
        return [
            [
                'slug' => 'brasil-estreia-com-vitoria',
                'title' => 'Brasil estreia com vitoria na Copa do Mundo 2026',
                'summary' => 'Selecao controla o jogo, marca duas vezes e assume a lideranca do grupo.',
                'category' => 'Resultados',
                'competition' => 'Copa do Mundo 2026',
                'competition_slug' => 'copa-do-mundo-2026',
                'published_at' => '2026-06-13T10:00:00-03:00',
                'image_token' => '🏆',
                'tone' => 'from-[#9f6122] to-[#25150b]',
                'featured' => true,
            ],
            [
                'slug' => 'rodrygo-e-vinicius-decisivos',
                'title' => 'Rodrygo e Vinicius Jr lideram ranking de participacoes em gols',
                'summary' => 'Dupla brasileira aparece no topo de gols e assistencias apos duas rodadas.',
                'category' => 'Estatisticas',
                'competition' => 'Copa do Mundo 2026',
                'competition_slug' => 'copa-do-mundo-2026',
                'published_at' => '2026-06-17T09:30:00-03:00',
                'image_token' => '⚡',
                'tone' => 'from-[#1c4972] to-[#071018]',
                'featured' => true,
            ],
            [
                'slug' => 'japao-busca-reacao',
                'title' => 'Japao busca reacao antes de enfrentar o Brasil',
                'summary' => 'Equipe aposta em velocidade pelos lados para seguir viva na competicao.',
                'category' => 'Previa',
                'competition' => 'Copa do Mundo 2026',
                'competition_slug' => 'copa-do-mundo-2026',
                'published_at' => '2026-06-18T16:45:00-03:00',
                'image_token' => '🇯🇵',
                'tone' => 'from-[#6e1d38] to-[#111a24]',
                'featured' => false,
            ],
            [
                'slug' => 'flamengo-vence-no-maracana',
                'title' => 'Flamengo vence no Maracana e larga bem na Serie A',
                'summary' => 'Pedro e Arrascaeta decidem em jogo movimentado contra o Atletico Mineiro.',
                'category' => 'Resultados',
                'competition' => 'Campeonato Brasileiro Serie A',
                'competition_slug' => 'brasileirao-serie-a',
                'published_at' => '2026-04-13T08:15:00-03:00',
                'image_token' => '🔴',
                'tone' => 'from-[#7e1d21] to-[#090d11]',
                'featured' => true,
            ],
            [
                'slug' => 'classico-paulista-termina-empatado',
                'title' => 'Palmeiras e Sao Paulo empatam em classico equilibrado',
                'summary' => 'Raphael Veiga e Calleri marcam em partida com alto volume ofensivo.',
                'category' => 'Resultados',
                'competition' => 'Campeonato Brasileiro Serie A',
                'competition_slug' => 'brasileirao-serie-a',
                'published_at' => '2026-04-14T11:20:00-03:00',
                'image_token' => '🟢',
                'tone' => 'from-[#175f3a] to-[#071018]',
                'featured' => false,
            ],
            [
                'slug' => 'proxima-rodada-brasileirao',
                'title' => 'Proxima rodada tem Flamengo x Palmeiras como destaque',
                'summary' => 'Confronto direto deve movimentar a parte de cima da tabela nacional.',
                'category' => 'Previa',
                'competition' => 'Campeonato Brasileiro Serie A',
                'competition_slug' => 'brasileirao-serie-a',
                'published_at' => '2026-04-18T14:00:00-03:00',
                'image_token' => '📅',
                'tone' => 'from-[#314f66] to-[#101820]',
                'featured' => false,
            ],
        ];
    }
}
