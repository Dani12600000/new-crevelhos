<?php

namespace App\Console\Commands;

use App\Models\Comentario;
use App\Models\Correcao;
use App\Models\PedidoRemocao;
use App\Models\Sugestao;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * RGPD: os contactos deixados nos formulários só servem para responder.
 * Apaga-os (o resto do registo fica) ao fim de 6 meses, como se promete no site:
 *  - sugestões, memórias e correções: 6 meses depois de chegarem;
 *  - pedidos de remoção: 6 meses depois de resolvidos (enquanto estão abertos, é preciso responder).
 *
 * Corre todos os dias pelo cron (routes/console.php).
 */
#[Signature('crevelhos:apagar-contactos')]
#[Description('Apaga os contactos de sugestões, memórias, correções e pedidos de remoção com mais de 6 meses')]
class ApagarContactos extends Command
{
    public const MESES = 6;

    public function handle(): int
    {
        $limite = now()->subMonths(self::MESES);

        $sugestoes = Sugestao::whereNotNull('contacto')->where('created_at', '<', $limite)->update(['contacto' => null]);
        $memorias = Comentario::whereNotNull('contacto')->where('created_at', '<', $limite)->update(['contacto' => null]);
        $correcoes = Correcao::whereNotNull('contacto')->where('created_at', '<', $limite)->update(['contacto' => null]);
        $pedidos = PedidoRemocao::whereNotNull('contacto')
            ->whereNotNull('data_resolucao')
            ->where('data_resolucao', '<', $limite->toDateString())
            ->update(['contacto' => null]);

        $this->info("Contactos apagados: {$sugestoes} de sugestões, {$memorias} de memórias, {$correcoes} de correções e {$pedidos} de pedidos de remoção.");

        return self::SUCCESS;
    }
}
