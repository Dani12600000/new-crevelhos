<?php

namespace Tests\Feature;

use App\Enums\EstadoSugestao;
use App\Enums\Papel;
use App\Enums\Origem;
use App\Enums\TipoPeca;
use App\Filament\Widgets\ResumoArquivo;
use App\Models\Comentario;
use App\Models\Correcao;
use App\Models\Marcacao;
use App\Models\Peca;
use App\Models\PedidoRemocao;
use App\Models\Pessoa;
use App\Models\Sugestao;
use App\Models\User;
use App\Support\AntiSpam;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Contributos enviados pelo site: tudo entra como pendente e nada fica público sem revisão. */
class ContributosTest extends TestCase
{
    use RefreshDatabase;

    /** Campos que um navegador de uma pessoa envia (formulário aberto há um minuto, armadilha vazia). */
    private function pessoaReal(array $dados): array
    {
        return $dados + [
            AntiSpam::CAMPO_INICIO => AntiSpam::marca(now()->subMinute()),
            AntiSpam::CAMPO_ARMADILHA => '',
        ];
    }

    // ------------------------------------------------------------ "Sabe quem é?"

    public function test_pagina_do_numero_abre_com_o_formulario(): void
    {
        $marcacao = Marcacao::factory()->create();

        $this->get("/peca/{$marcacao->peca->ref}/numero/{$marcacao->numero}")
            ->assertOk()
            ->assertSee("Sabe quem é o número {$marcacao->numero}?")
            ->assertSee('name="'.AntiSpam::CAMPO_ARMADILHA.'"', false)
            ->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_pagina_da_peca_tem_o_sabe_quem_e_ligado_ao_formulario(): void
    {
        $marcacao = Marcacao::factory()->create();
        $peca = $marcacao->peca;

        $this->get("/peca/{$peca->ref}")
            ->assertOk()
            ->assertSee(route('peca.identificar', [$peca, $marcacao->numero]))
            ->assertSee('data-dialogo-identificar', false)
            ->assertDontSee('mailto:s.r.casaisrevelhos@gmail.com?subject=Sobre%20a%20pe%C3%A7a%20'.$peca->ref.'%20%E2%80%94', false);
    }

    public function test_sugestao_do_site_fica_pendente_e_nao_aparece_no_site(): void
    {
        $marcacao = Marcacao::factory()->create();
        $peca = $marcacao->peca;

        $this->post("/peca/{$peca->ref}/numero/{$marcacao->numero}", $this->pessoaReal([
            'nome' => 'Nome de exemplo',
            'alcunha' => 'Alcunha de exemplo',
            'justificacao' => 'Exemplo: é o meu avô.',
            'autor_nome' => 'Autor de exemplo',
            'contacto' => 'exemplo@exemplo.pt',
            'autorizo' => '1',
        ]))
            ->assertRedirect(route('peca', $peca).'#titulo-quem')
            ->assertSessionHas('obrigado.onde', 'quem');

        $sugestao = Sugestao::sole();
        $this->assertSame('Nome de exemplo', $sugestao->nome_sugerido);
        $this->assertSame('Alcunha de exemplo', $sugestao->alcunha_sugerida);
        $this->assertSame('Exemplo: é o meu avô.', $sugestao->justificacao);
        $this->assertSame('exemplo@exemplo.pt', $sugestao->contacto);
        $this->assertSame(Origem::Site, $sugestao->fonte);
        $this->assertSame(EstadoSugestao::Pendente, $sugestao->estado);
        $this->assertTrue($sugestao->data->isToday());
        $this->assertNull($marcacao->fresh()->pessoa_id);

        $this->get("/peca/{$peca->ref}")->assertDontSee('Nome de exemplo')->assertDontSee('exemplo@exemplo.pt');
    }

    public function test_aceitar_sugestao_do_site_traz_a_alcunha(): void
    {
        $marcacao = Marcacao::factory()->create();
        $sugestao = Sugestao::create([
            'marcacao_id' => $marcacao->id,
            'nome_sugerido' => 'Nome de exemplo',
            'alcunha_sugerida' => 'Alcunha de exemplo',
            'fonte' => Origem::Site,
        ]);

        $pessoa = $sugestao->aceitar();

        $this->assertSame('Alcunha de exemplo', $pessoa->alcunha);
    }

    public function test_nao_e_esta_pessoa_regista_quem_estava_identificado(): void
    {
        $pessoa = Pessoa::factory()->create();
        $marcacao = Marcacao::factory()->for($pessoa)->create();

        $this->get("/peca/{$marcacao->peca->ref}")->assertSee('Não é?');
        $this->get("/peca/{$marcacao->peca->ref}/numero/{$marcacao->numero}")->assertSee("Não é {$pessoa->nome}?");

        $this->post("/peca/{$marcacao->peca->ref}/numero/{$marcacao->numero}", $this->pessoaReal(['nome' => 'Outro nome de exemplo']))
            ->assertSessionHasNoErrors();

        $sugestao = Sugestao::sole();
        $this->assertSame($pessoa->id, $sugestao->contesta_pessoa_id);
        $this->assertSame($pessoa->id, $marcacao->fresh()->pessoa_id, 'A pessoa só muda quando o editor aceitar.');
    }

    public function test_robos_nao_gravam_nada_mas_recebem_o_mesmo_agradecimento(): void
    {
        $marcacao = Marcacao::factory()->create();
        $url = "/peca/{$marcacao->peca->ref}/numero/{$marcacao->numero}";

        // Preencheu o campo escondido.
        $this->post($url, $this->pessoaReal(['nome' => 'Nome de exemplo', AntiSpam::CAMPO_ARMADILHA => 'http://spam.example']))
            ->assertSessionHas('obrigado.onde', 'quem');
        // Enviou logo a seguir a abrir o formulário.
        $this->post($url, $this->pessoaReal(['nome' => 'Nome de exemplo', AntiSpam::CAMPO_INICIO => AntiSpam::marca(now())]))
            ->assertSessionHas('obrigado.onde', 'quem');
        // Sem a marca de tempo, ou com uma inventada.
        $this->post($url, ['nome' => 'Nome de exemplo'])->assertSessionHas('obrigado.onde', 'quem');
        $this->post($url, ['nome' => 'Nome de exemplo', AntiSpam::CAMPO_INICIO => '1700000000']);
        // Formulário aberto há mais de 2 dias.
        $this->post($url, $this->pessoaReal(['nome' => 'Nome de exemplo', AntiSpam::CAMPO_INICIO => AntiSpam::marca(now()->subDays(3))]));

        $this->assertSame(0, Sugestao::count());
    }

    public function test_validacao_do_sabe_quem_e(): void
    {
        $marcacao = Marcacao::factory()->create();
        $url = "/peca/{$marcacao->peca->ref}/numero/{$marcacao->numero}";
        $voltar = route('peca.identificar', [$marcacao->peca, $marcacao->numero]).'#formulario';

        $this->post($url, $this->pessoaReal(['nome' => '']))
            ->assertRedirect($voltar)
            ->assertSessionHasErrors(['nome' => 'Escreva o nome da pessoa, por favor.']);

        $this->post($url, $this->pessoaReal(['nome' => 'Veja https://exemplo.pt']))->assertSessionHasErrors('nome');
        $this->post($url, $this->pessoaReal(['nome' => str_repeat('a', 121)]))->assertSessionHasErrors('nome');

        // Deixou contacto mas não autorizou que se guarde.
        $this->post($url, $this->pessoaReal(['nome' => 'Nome de exemplo', 'contacto' => 'exemplo@exemplo.pt']))
            ->assertSessionHasErrors('autorizo');
        // Sem contacto não é preciso autorizar nada.
        $this->post($url, $this->pessoaReal(['nome' => 'Nome de exemplo']))->assertSessionHasNoErrors();

        $this->assertSame(1, Sugestao::count());
    }

    public function test_so_se_pode_sugerir_para_numeros_visiveis_no_site(): void
    {
        $oculta = Marcacao::factory()->create(['oculta' => true]);
        $pessoaOculta = Marcacao::factory()->for(Pessoa::factory()->oculta())->create();
        $porPublicar = Marcacao::factory()->for(Peca::factory()->porPublicar())->create();
        $cartaz = Marcacao::factory()->for(Peca::factory()->tipo(TipoPeca::Cartaz))->create();

        foreach ([$oculta, $pessoaOculta, $porPublicar, $cartaz] as $marcacao) {
            $url = "/peca/{$marcacao->peca->ref}/numero/{$marcacao->numero}";
            $this->get($url)->assertNotFound();
            $this->post($url, $this->pessoaReal(['nome' => 'Nome de exemplo']))->assertNotFound();
        }

        $this->get('/peca/'.Marcacao::factory()->create()->peca->ref.'/numero/99')->assertNotFound();
        $this->assertSame(0, Sugestao::count());
    }

    // ------------------------------------------------------------ memórias

    public function test_memoria_do_site_so_aparece_depois_de_publicada(): void
    {
        $peca = Peca::factory()->create();

        $this->post("/peca/{$peca->ref}/memoria", $this->pessoaReal([
            'texto' => 'Memória de exemplo, só para o teste.',
            'autor' => 'Autor de exemplo',
            'contacto' => 'exemplo@exemplo.pt',
            'autorizo' => '1',
        ]))
            ->assertRedirect(route('peca', $peca).'#titulo-memorias')
            ->assertSessionHas('obrigado.onde', 'memorias');

        $memoria = Comentario::sole();
        $this->assertFalse($memoria->publicado);
        $this->assertSame(Origem::Site, $memoria->origem);
        $this->assertSame('exemplo@exemplo.pt', $memoria->contacto);

        $this->get("/peca/{$peca->ref}")->assertDontSee('Memória de exemplo, só para o teste.');

        $memoria->update(['publicado' => true]);

        $this->get("/peca/{$peca->ref}")
            ->assertSee('Memória de exemplo, só para o teste.')
            ->assertSee('Autor de exemplo')
            ->assertDontSee('exemplo@exemplo.pt');
    }

    public function test_erros_da_memoria_ficam_no_formulario_da_memoria(): void
    {
        $peca = Peca::factory()->create();

        $this->post("/peca/{$peca->ref}/memoria", $this->pessoaReal(['texto' => 'curta']))
            ->assertRedirect(route('peca', $peca).'#partilhar-memoria')
            ->assertSessionHasErrorsIn('memoria', 'texto');

        $this->post("/peca/{$peca->ref}/memoria", $this->pessoaReal(['texto' => 'Spam https://a.example https://b.example https://c.example']))
            ->assertSessionHasErrorsIn('memoria', 'texto');

        $this->assertSame(0, Comentario::count());
    }

    public function test_nao_ha_memorias_em_pecas_por_publicar(): void
    {
        $peca = Peca::factory()->porPublicar()->create();

        $this->post("/peca/{$peca->ref}/memoria", $this->pessoaReal(['texto' => 'Memória de exemplo, só para o teste.']))
            ->assertNotFound();
    }

    // ------------------------------------------------------------ correções à ficha

    public function test_escreva_nos_abre_o_formulario_do_site_em_vez_do_email(): void
    {
        $peca = Peca::factory()->create();

        $this->get("/peca/{$peca->ref}")
            ->assertOk()
            ->assertSee(route('peca.correcao', $peca))
            ->assertDontSee('?subject=Sobre%20a%20pe%C3%A7a', false);

        $this->get("/peca/{$peca->ref}/correcao")
            ->assertOk()
            ->assertSee('Tem uma correção ou mais informação?')
            ->assertSee('name="'.AntiSpam::CAMPO_ARMADILHA.'"', false)
            ->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_correcao_do_site_fica_por_tratar_e_nunca_aparece_no_site(): void
    {
        $peca = Peca::factory()->create();

        $this->post("/peca/{$peca->ref}/correcao", $this->pessoaReal([
            'texto' => 'Correção de exemplo, só para o teste.',
            'autor' => 'Autor de exemplo',
            'contacto' => 'exemplo@exemplo.pt',
            'autorizo' => '1',
        ]))
            ->assertRedirect(route('peca', $peca).'#ficha')
            ->assertSessionHas('obrigado.onde', 'correcao');

        $correcao = Correcao::sole();
        $this->assertSame($peca->id, $correcao->peca_id);
        $this->assertSame(Origem::Site, $correcao->origem);
        $this->assertSame('exemplo@exemplo.pt', $correcao->contacto);
        $this->assertFalse($correcao->estaTratada());

        $this->get("/peca/{$peca->ref}")
            ->assertDontSee('Correção de exemplo, só para o teste.')
            ->assertDontSee('exemplo@exemplo.pt');
    }

    public function test_validacao_e_robos_na_correcao(): void
    {
        $peca = Peca::factory()->create();
        $url = "/peca/{$peca->ref}/correcao";

        $this->post($url, $this->pessoaReal(['texto' => 'curta']))
            ->assertRedirect(route('peca.correcao', $peca).'#formulario')
            ->assertSessionHasErrors('texto');
        $this->post($url, $this->pessoaReal(['texto' => 'Correção de exemplo.', 'contacto' => 'exemplo@exemplo.pt']))
            ->assertSessionHasErrors('autorizo');
        $this->post($url, $this->pessoaReal(['texto' => 'Correção de exemplo.', AntiSpam::CAMPO_ARMADILHA => 'http://spam.example']))
            ->assertSessionHas('obrigado.onde', 'correcao');

        $this->assertSame(0, Correcao::count());
    }

    public function test_nao_ha_correcoes_em_pecas_por_publicar(): void
    {
        $peca = Peca::factory()->porPublicar()->create();

        $this->get("/peca/{$peca->ref}/correcao")->assertNotFound();
        $this->post("/peca/{$peca->ref}/correcao", $this->pessoaReal(['texto' => 'Correção de exemplo.']))->assertNotFound();
    }

    // ------------------------------------------------------------ pedidos de remoção

    public function test_pedido_de_remocao_pelo_site_fica_por_resolver_e_nao_esconde_nada(): void
    {
        $pessoa = Pessoa::factory()->create();
        $marcacao = Marcacao::factory()->for($pessoa)->create();
        $peca = $marcacao->peca;

        $this->get(route('privacidade', ['peca' => $peca->ref]))->assertOk()->assertSee('value="'.$peca->ref.'"', false);

        $this->post('/privacidade/pedido', $this->pessoaReal([
            'requerente' => 'Requerente de exemplo',
            'contacto' => 'exemplo@exemplo.pt',
            'autorizo' => '1',
            'peca' => mb_strtolower($peca->ref),
            'numero' => (string) $marcacao->numero,
            'pedido' => 'Pedido de exemplo: retirem o nome.',
        ]))
            ->assertRedirect(route('privacidade').'#pedido')
            ->assertSessionHas('obrigado.onde', 'remocao');

        $pedido = PedidoRemocao::sole();
        $this->assertSame(Origem::Site, $pedido->origem);
        $this->assertSame($peca->id, $pedido->peca_id);
        $this->assertSame($marcacao->id, $pedido->marcacao_id);
        $this->assertSame($pessoa->id, $pedido->pessoa_id);
        $this->assertNull($pedido->data_resolucao);
        $this->assertStringContainsString($peca->ref, $pedido->pedido);

        // Só o editor decide o que esconder.
        $this->assertFalse($marcacao->fresh()->oculta);
        $this->assertFalse($pessoa->fresh()->oculta);
    }

    public function test_pedido_de_remocao_exige_nome_contacto_e_autorizacao(): void
    {
        $this->post('/privacidade/pedido', $this->pessoaReal(['pedido' => 'Pedido de exemplo.']))
            ->assertRedirect(route('privacidade').'#pedido')
            ->assertSessionHasErrors(['requerente', 'contacto']);

        $this->post('/privacidade/pedido', $this->pessoaReal([
            'requerente' => 'Requerente de exemplo',
            'contacto' => 'exemplo@exemplo.pt',
            'pedido' => 'Pedido de exemplo.',
        ]))->assertSessionHasErrors('autorizo');

        $this->post('/privacidade/pedido', $this->pessoaReal([
            'requerente' => 'Requerente de exemplo',
            'contacto' => 'exemplo@exemplo.pt',
            'autorizo' => '1',
            'peca' => 'CRV-F-9999',
            'pedido' => 'Pedido de exemplo.',
        ]))->assertSessionHasErrors('peca');

        $this->assertSame(0, PedidoRemocao::count());
    }

    // ------------------------------------------------------------ backoffice

    public function test_backoffice_mostra_o_que_chegou_pelo_site(): void
    {
        $this->actingAs(User::factory()->create(['papel' => Papel::Editor]));

        $pessoa = Pessoa::factory()->create(['nome' => 'Pessoa de exemplo']);
        $peca = Peca::factory()->create(['ficheiro' => 'pecas/exemplo/original.jpg']); // o editor de marcações precisa de imagem
        $marcacao = Marcacao::factory()->for($peca)->for($pessoa)->create();
        $sugestao = Sugestao::create([
            'marcacao_id' => $marcacao->id,
            'nome_sugerido' => 'Nome de exemplo',
            'justificacao' => 'Justificação de exemplo',
            'autor_nome' => 'Autor de exemplo',
            'contacto' => 'exemplo@exemplo.pt',
            'contesta_pessoa_id' => $pessoa->id,
            'fonte' => Origem::Site,
        ]);
        Comentario::create(['peca_id' => $marcacao->peca_id, 'texto' => 'Memória de exemplo', 'contacto' => 'memoria@exemplo.pt', 'origem' => Origem::Site]);
        PedidoRemocao::create([
            'requerente' => 'Requerente de exemplo',
            'contacto' => 'pedido@exemplo.pt',
            'origem' => Origem::Site,
            'data_pedido' => today(),
            'peca_id' => $marcacao->peca_id,
            'pedido' => 'Pedido de exemplo',
        ]);

        $this->get('/admin/sugestoes')->assertOk()
            ->assertSee('Justificação de exemplo')
            ->assertSee('Autor de exemplo')
            ->assertSee('exemplo@exemplo.pt');
        $this->get("/admin/sugestoes/{$sugestao->id}/edit")->assertOk()->assertSee('Quem sugeriu');
        $this->get('/admin/comentarios')->assertOk()->assertSee('memoria@exemplo.pt');
        $this->get('/admin/pedidos-remocao')->assertOk()->assertSee('pedido@exemplo.pt')->assertSee($marcacao->peca->ref);
        $correcao = Correcao::create(['peca_id' => $peca->id, 'texto' => 'Correção de exemplo', 'contacto' => 'correcao@exemplo.pt', 'origem' => Origem::Site]);
        $this->get('/admin/correcoes')->assertOk()->assertSee('Correção de exemplo')->assertSee('correcao@exemplo.pt');
        $this->get("/admin/correcoes/{$correcao->id}/edit")->assertOk()->assertSee('Editar a peça');
        Livewire::test(ResumoArquivo::class)->assertSee('Correções por tratar');
        // Os widgets do painel carregam em diferido (lazy): testa-se o widget diretamente.
        Livewire::test(ResumoArquivo::class)->assertSee('Pedidos de remoção por resolver')->assertSee('1 chegou pelo site');
        $this->get("/admin/pecas/{$marcacao->peca->ref}/marcacoes")->assertOk()->assertSee('Justificação de exemplo');
    }

    // ------------------------------------------------------------ RGPD: contactos

    public function test_contactos_sao_apagados_ao_fim_de_6_meses(): void
    {
        $marcacao = Marcacao::factory()->create();
        $base = ['marcacao_id' => $marcacao->id, 'nome_sugerido' => 'Nome de exemplo', 'contacto' => 'exemplo@exemplo.pt'];

        $this->travelTo(now()->subMonths(7));
        $sugestaoAntiga = Sugestao::create($base);
        $memoriaAntiga = Comentario::create(['peca_id' => $marcacao->peca_id, 'texto' => 'Memória de exemplo', 'contacto' => 'exemplo@exemplo.pt']);
        $correcaoAntiga = Correcao::create(['peca_id' => $marcacao->peca_id, 'texto' => 'Correção de exemplo', 'contacto' => 'exemplo@exemplo.pt']);
        $this->travelBack();

        $sugestaoRecente = Sugestao::create($base);
        $pedidoResolvidoHaMuito = PedidoRemocao::create([
            'requerente' => 'Requerente de exemplo', 'contacto' => 'exemplo@exemplo.pt', 'pedido' => 'Pedido de exemplo',
            'data_pedido' => now()->subYear(), 'data_resolucao' => now()->subMonths(7),
        ]);
        $pedidoAberto = PedidoRemocao::create([
            'requerente' => 'Requerente de exemplo', 'contacto' => 'exemplo@exemplo.pt', 'pedido' => 'Pedido de exemplo',
            'data_pedido' => now()->subYear(),
        ]);

        $this->artisan('crevelhos:apagar-contactos')->assertSuccessful();

        $this->assertNull($sugestaoAntiga->fresh()->contacto);
        $this->assertSame('Nome de exemplo', $sugestaoAntiga->fresh()->nome_sugerido, 'Só se apaga o contacto.');
        $this->assertNull($memoriaAntiga->fresh()->contacto);
        $this->assertNull($correcaoAntiga->fresh()->contacto);
        $this->assertNull($pedidoResolvidoHaMuito->fresh()->contacto);
        $this->assertSame('exemplo@exemplo.pt', $sugestaoRecente->fresh()->contacto);
        $this->assertSame('exemplo@exemplo.pt', $pedidoAberto->fresh()->contacto, 'Pedidos por resolver mantêm o contacto.');
    }

    // ------------------------------------------------------------ limite por IP

    public function test_limite_de_envios_por_ip(): void
    {
        $peca = Peca::factory()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->post("/peca/{$peca->ref}/memoria", $this->pessoaReal(['texto' => "Memória de exemplo número {$i}."]))
                ->assertSessionDoesntHaveErrors('contributo');
        }

        $this->post("/peca/{$peca->ref}/memoria", $this->pessoaReal(['texto' => 'Memória de exemplo a mais.']))
            ->assertRedirect()
            ->assertSessionHasErrors('contributo');

        $this->assertSame(30, Comentario::count());
    }
}
