<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoSugestao;
use App\Enums\Origem;
use App\Filament\Resources\Comentarios\ComentarioResource;
use App\Filament\Resources\Correcoes\CorrecaoResource;
use App\Filament\Resources\Pecas\PecaResource;
use App\Filament\Resources\PedidosRemocao\PedidoRemocaoResource;
use App\Filament\Resources\Sugestoes\SugestaoResource;
use App\Models\Comentario;
use App\Models\Correcao;
use App\Models\Marcacao;
use App\Models\Peca;
use App\Models\PedidoRemocao;
use App\Models\Sugestao;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** O que há para fazer, logo à entrada do backoffice. */
class ResumoArquivo extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $sugestoes = Sugestao::where('estado', EstadoSugestao::Pendente);
        $memorias = Comentario::where('publicado', false);
        $pedidos = PedidoRemocao::whereNull('data_resolucao')->count();
        $correcoes = Correcao::whereNull('tratada_em')->count();

        return [
            Stat::make('Peças publicadas', Peca::publicadas()->count())
                ->description(Peca::where('publicado', false)->count().' por publicar')
                ->url(PecaResource::getUrl()),
            Stat::make('Sem título', Peca::whereNull('titulo')->count())
                ->description('Peças à espera de um título')
                ->url(PecaResource::getUrl()),
            Stat::make('Sugestões pendentes', $sugestoes->count())
                ->description($this->doSite((clone $sugestoes)->where('fonte', Origem::Site)->count())
                    .' · '.Marcacao::whereNull('pessoa_id')->count().' números por identificar')
                ->color('warning')
                ->url(SugestaoResource::getUrl()),
            Stat::make('Memórias por publicar', $memorias->count())
                ->description($this->doSite((clone $memorias)->where('origem', Origem::Site)->count()))
                ->url(ComentarioResource::getUrl()),
            Stat::make('Correções por tratar', $correcoes)
                ->description($correcoes > 0 ? 'Informação nova para as fichas' : 'Nenhuma à espera')
                ->color($correcoes > 0 ? 'warning' : 'gray')
                ->url(CorrecaoResource::getUrl()),
            Stat::make('Pedidos de remoção por resolver', $pedidos)
                ->description($pedidos > 0 ? 'Tratar quanto antes (RGPD)' : 'Nenhum à espera')
                ->color($pedidos > 0 ? 'danger' : 'gray')
                ->url(PedidoRemocaoResource::getUrl()),
        ];
    }

    private function doSite(int $quantos): string
    {
        return $quantos === 1 ? '1 chegou pelo site' : "{$quantos} chegaram pelo site";
    }
}
