<?php

namespace Tests\Feature;

use App\Enums\Papel;
use App\Filament\Resources\PedidosRemocao\Pages\CreatePedidoRemocao;
use App\Filament\Resources\PedidosRemocao\Pages\EditPedidoRemocao;
use App\Filament\Resources\PedidosRemocao\Pages\ListPedidosRemocao;
use App\Models\Marcacao;
use App\Models\Peca;
use App\Models\PedidoRemocao;
use App\Models\Pessoa;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PedidosRemocaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['papel' => Papel::Editor]));
    }

    private function pedido(array $atributos = []): PedidoRemocao
    {
        return PedidoRemocao::create($atributos + [
            'requerente' => 'Requerente de exemplo',
            'data_pedido' => '2026-11-01',
            'pedido' => 'Pedido de exemplo',
        ]);
    }

    public function test_paginas_abrem(): void
    {
        $pedido = $this->pedido();

        $this->get('/admin/pedidos-remocao')->assertOk()->assertSee('Requerente de exemplo');
        $this->get('/admin/pedidos-remocao/create')->assertOk();
        $this->get("/admin/pedidos-remocao/{$pedido->id}/edit")->assertOk();
    }

    public function test_regista_quem_pediu_sobre_quem_e_o_que_se_fez(): void
    {
        $pessoa = Pessoa::factory()->create();
        $marcacao = Marcacao::factory()->create(['peca_id' => Peca::factory()->create()->id, 'pessoa_id' => $pessoa->id]);

        Livewire::test(CreatePedidoRemocao::class)
            ->fillForm([
                'requerente' => 'Requerente de exemplo',
                'contacto' => 'exemplo@exemplo.pt',
                'data_pedido' => '2026-11-01',
                'pessoa_id' => $pessoa->id,
                'marcacao_id' => $marcacao->id,
                'pedido' => 'Retirar o nome da fotografia.',
                'acao_tomada' => 'Número escondido.',
                'data_resolucao' => '2026-11-03',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $pedido = PedidoRemocao::sole();
        $this->assertSame([$pessoa->id, $marcacao->id], [$pedido->pessoa_id, $pedido->marcacao_id]);
        $this->assertSame('Número escondido.', $pedido->acao_tomada);
        $this->assertSame('2026-11-03', $pedido->data_resolucao->format('Y-m-d'));
    }

    public function test_resolucao_nao_pode_ser_anterior_ao_pedido(): void
    {
        Livewire::test(CreatePedidoRemocao::class)
            ->fillForm([
                'requerente' => 'Requerente de exemplo',
                'data_pedido' => '2026-11-05',
                'pedido' => 'Pedido de exemplo',
                'data_resolucao' => '2026-11-01',
            ])
            ->call('create')
            ->assertHasFormErrors(['data_resolucao']);
    }

    public function test_filtro_por_resolver(): void
    {
        $porResolver = $this->pedido();
        $resolvido = $this->pedido(['data_resolucao' => '2026-11-03']);

        Livewire::test(ListPedidosRemocao::class)
            ->filterTable('resolvido', false)
            ->assertCanSeeTableRecords([$porResolver])
            ->assertCanNotSeeTableRecords([$resolvido]);
    }

    public function test_registo_fica_quando_a_pessoa_e_apagada(): void
    {
        $pessoa = Pessoa::factory()->create();
        $pedido = $this->pedido(['pessoa_id' => $pessoa->id]);

        $pessoa->delete();

        $this->assertNull($pedido->refresh()->pessoa_id);
        $this->assertSame('Pedido de exemplo', $pedido->pedido);
    }

    public function test_ao_juntar_pessoas_o_pedido_acompanha_a_que_fica(): void
    {
        $fica = Pessoa::factory()->create();
        $duplicada = Pessoa::factory()->create();
        $pedido = $this->pedido(['pessoa_id' => $duplicada->id]);

        $duplicada->juntarEm($fica);

        $this->assertSame($fica->id, $pedido->refresh()->pessoa_id);
    }

    public function test_esconder_o_numero_regista_e_resolve(): void
    {
        $this->travelTo('2026-11-05');
        $peca = Peca::factory()->create(['ref' => 'CRV-F-0901']);
        $marcacao = Marcacao::factory()->create(['peca_id' => $peca->id, 'numero' => 3]);
        $outra = Marcacao::factory()->create(['peca_id' => $peca->id, 'numero' => 4]);
        $pedido = $this->pedido(['marcacao_id' => $marcacao->id, 'acao_tomada' => 'Falei com a pessoa.']);

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])
            ->callAction('esconderMarcacoes', ['resolver' => true])
            ->assertHasNoActionErrors()
            ->assertSchemaStateSet(['data_resolucao' => '2026-11-05']);

        $this->assertTrue($marcacao->refresh()->oculta);
        $this->assertFalse($outra->refresh()->oculta);
        $this->assertTrue($peca->refresh()->publicado, 'a fotografia continua no site');

        $pedido->refresh();
        $this->assertSame("Falei com a pessoa.\n05/11/2026: Número escondido no site: n.º 3 da CRV-F-0901.", $pedido->acao_tomada);
        $this->assertSame('2026-11-05', $pedido->data_resolucao->format('Y-m-d'));
    }

    public function test_sem_numero_esconde_os_numeros_da_pessoa_na_peca(): void
    {
        $peca = Peca::factory()->create();
        $pessoa = Pessoa::factory()->create();
        $dela = Marcacao::factory()->create(['peca_id' => $peca->id, 'pessoa_id' => $pessoa->id]);
        $deOutraPeca = Marcacao::factory()->create(['peca_id' => Peca::factory()->create()->id, 'pessoa_id' => $pessoa->id]);
        $pedido = $this->pedido(['peca_id' => $peca->id, 'pessoa_id' => $pessoa->id]);

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])
            ->callAction('esconderMarcacoes', ['resolver' => false]);

        $this->assertTrue($dela->refresh()->oculta);
        $this->assertFalse($deOutraPeca->refresh()->oculta);
        $this->assertNull($pedido->refresh()->data_resolucao, 'sem a caixa marcada, o pedido continua por resolver');
    }

    public function test_esconder_a_pessoa_ligada_ao_numero(): void
    {
        $pessoa = Pessoa::factory()->create();
        $marcacao = Marcacao::factory()->create(['peca_id' => Peca::factory()->create()->id, 'pessoa_id' => $pessoa->id]);
        $pedido = $this->pedido(['marcacao_id' => $marcacao->id]);

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])
            ->callAction('esconderPessoa', ['resolver' => true]);

        $this->assertTrue($pessoa->refresh()->oculta);
        $this->assertFalse($marcacao->refresh()->oculta);
        $this->assertStringContainsString('Pessoa escondida em todo o site: '.$pessoa->nome.'.', $pedido->refresh()->acao_tomada);
        $this->assertTrue($pedido->estaResolvido());
    }

    public function test_retirar_a_peca_do_site(): void
    {
        $peca = Peca::factory()->create(['ref' => 'CRV-F-0902']);
        $pedido = $this->pedido(['peca_id' => $peca->id]);

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])
            ->assertActionHidden('esconderMarcacoes')
            ->assertActionHidden('esconderPessoa')
            ->callAction('despublicarPeca', ['resolver' => true]);

        $this->assertFalse($peca->refresh()->publicado);
        $this->assertStringEndsWith('Peça retirada do site: CRV-F-0902.', $pedido->refresh()->acao_tomada);

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])->assertActionHidden('despublicarPeca');
    }

    public function test_dar_como_resolvido_com_nota(): void
    {
        $this->travelTo('2026-11-06');
        $pedido = $this->pedido();

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])
            ->callAction('resolver', ['nota' => 'Respondido por email.'])
            ->assertHasNoActionErrors();

        $pedido->refresh();
        $this->assertSame('06/11/2026: Respondido por email.', $pedido->acao_tomada);
        $this->assertSame('2026-11-06', $pedido->data_resolucao->format('Y-m-d'));

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])->assertActionHidden('resolver');
    }

    public function test_acoes_escondidas_quando_ja_nao_ha_nada_a_esconder(): void
    {
        $pessoa = Pessoa::factory()->create(['oculta' => true]);
        $marcacao = Marcacao::factory()->create([
            'peca_id' => Peca::factory()->porPublicar()->create()->id,
            'pessoa_id' => $pessoa->id,
            'oculta' => true,
        ]);
        $pedido = $this->pedido(['marcacao_id' => $marcacao->id]);

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])
            ->assertActionHidden('esconderMarcacoes')
            ->assertActionHidden('esconderPessoa')
            ->assertActionHidden('despublicarPeca')
            ->assertActionVisible('resolver');
    }

    public function test_so_o_admin_apaga_o_registo(): void
    {
        $pedido = $this->pedido();

        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])->assertActionHidden(DeleteAction::class);

        $this->actingAs(User::factory()->create(['papel' => Papel::Admin]));
        Livewire::test(EditPedidoRemocao::class, ['record' => $pedido->id])->assertActionVisible(DeleteAction::class);
    }
}
