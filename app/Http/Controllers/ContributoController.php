<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSugestao;
use App\Enums\Origem;
use App\Http\Requests\CorrecaoRequest;
use App\Http\Requests\IdentificarRequest;
use App\Http\Requests\MemoriaRequest;
use App\Http\Requests\PedidoRemocaoRequest;
use App\Models\Comentario;
use App\Models\Correcao;
use App\Models\Marcacao;
use App\Models\Peca;
use App\Models\PedidoRemocao;
use App\Models\Sugestao;
use App\Support\AntiSpam;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Contributos enviados pelo site: "Sabe quem é?", memórias, correções à ficha e pedidos de remoção.
 * Nada fica público aqui: tudo entra como pendente e é revisto no backoffice.
 */
class ContributoController extends Controller
{
    /** Página própria de um número (para quem não tem JavaScript e para os erros do formulário). */
    public function identificarForm(Peca $peca, int $numero): View
    {
        $marcacao = $this->marcacaoPublica($peca, $numero);

        return view('contributos.identificar', compact('peca', 'marcacao'));
    }

    public function identificar(IdentificarRequest $request, Peca $peca, int $numero): RedirectResponse
    {
        $marcacao = $this->marcacaoPublica($peca, $numero);
        $obrigado = $this->obrigado('quem', "Obrigado! A sua sugestão para o número {$numero} vai ser revista antes de aparecer no site.");

        if (AntiSpam::eRobo($request)) {
            return $obrigado; // finge que correu bem: não ensina o robô a contornar
        }

        Sugestao::create([
            'marcacao_id' => $marcacao->id,
            'nome_sugerido' => $request->validated('nome'),
            'alcunha_sugerida' => $request->validated('alcunha'),
            'justificacao' => $request->validated('justificacao'),
            'autor_nome' => $request->validated('autor_nome'),
            'contacto' => $request->validated('contacto'),
            'contesta_pessoa_id' => $marcacao->pessoa_id,
            'fonte' => Origem::Site,
            'data' => today(),
            'estado' => EstadoSugestao::Pendente,
        ]);

        return $obrigado;
    }

    public function memoria(MemoriaRequest $request, Peca $peca): RedirectResponse
    {
        abort_unless($peca->publicado, 404);
        $obrigado = $this->obrigado('memorias', 'Obrigado por partilhar! A sua memória vai ser lida antes de aparecer no site.');

        if (AntiSpam::eRobo($request)) {
            return $obrigado;
        }

        Comentario::create([
            'peca_id' => $peca->id,
            'texto' => $request->validated('texto'),
            'autor' => $request->validated('autor'),
            'contacto' => $request->validated('contacto'),
            'origem' => Origem::Site,
            'data' => today(),
            'publicado' => false,
        ]);

        return $obrigado;
    }

    /** Formulário "Tem uma correção ou mais informação?" da ficha da peça. */
    public function correcaoForm(Peca $peca): View
    {
        abort_unless($peca->publicado, 404);

        return view('contributos.correcao', compact('peca'));
    }

    /** Correções à ficha: nunca aparecem no site, servem para quem cataloga corrigir a peça. */
    public function correcao(CorrecaoRequest $request, Peca $peca): RedirectResponse
    {
        abort_unless($peca->publicado, 404);
        $obrigado = $this->obrigado('correcao', 'Obrigado! A sua mensagem vai ser lida por quem cataloga o arquivo.');

        if (AntiSpam::eRobo($request)) {
            return $obrigado;
        }

        Correcao::create([
            'peca_id' => $peca->id,
            'texto' => $request->validated('texto'),
            'autor' => $request->validated('autor'),
            'contacto' => $request->validated('contacto'),
            'origem' => Origem::Site,
            'data' => today(),
        ]);

        return $obrigado;
    }

    public function remocao(PedidoRemocaoRequest $request): RedirectResponse
    {
        $obrigado = redirect()->to(route('privacidade').'#pedido')->with('obrigado', [
            'onde' => 'remocao',
            'mensagem' => 'Recebemos o seu pedido. Vamos tratar dele e responder-lhe para o contacto que deixou.',
        ]);

        if (AntiSpam::eRobo($request)) {
            return $obrigado;
        }

        $peca = filled($request->validated('peca')) ? Peca::where('ref', $request->validated('peca'))->first() : null;
        $numero = $request->validated('numero');
        $marcacao = $peca && $numero ? $peca->marcacoes()->where('numero', $numero)->first() : null;

        // A referência e o número ficam também no texto: o registo mantém-se
        // mesmo que a peça ou o número venham a ser apagados.
        $indicacao = collect([$peca?->ref, $numero ? "n.º {$numero}" : null])->filter()->implode(' · ');

        PedidoRemocao::create([
            'requerente' => $request->validated('requerente'),
            'contacto' => $request->validated('contacto'),
            'origem' => Origem::Site,
            'data_pedido' => today(),
            'peca_id' => $peca?->id,
            'marcacao_id' => $marcacao?->id,
            'pessoa_id' => $marcacao?->pessoa_id,
            'pedido' => $request->validated('pedido').($indicacao ? "\n\n(Indicado no formulário do site: {$indicacao}.)" : ''),
        ]);

        // De propósito, não se esconde nada automaticamente: qualquer pessoa podia
        // esconder o arquivo todo. O pedido fica em destaque no backoffice.
        return $obrigado;
    }

    /** O número tem de estar visível no site e a peça publicada e com marcações. */
    private function marcacaoPublica(Peca $peca, int $numero): Marcacao
    {
        abort_unless($peca->publicado && $peca->tipo->permiteMarcacoes(), 404);

        return $peca->marcacoes()->publicas()->with(['pessoa', 'sugestoesNoSite'])->where('numero', $numero)->firstOrFail();
    }

    /** Volta à página da peça, à secção certa, com a mensagem de agradecimento. */
    private function obrigado(string $onde, string $mensagem): RedirectResponse
    {
        $peca = request()->route('peca');
        $ancora = match ($onde) {
            'quem' => '#titulo-quem',
            'correcao' => '#ficha',
            default => '#titulo-memorias',
        };

        return redirect()->to(route('peca', $peca).$ancora)->with('obrigado', compact('onde', 'mensagem'));
    }
}
