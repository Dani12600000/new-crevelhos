<?php

namespace Tests\Feature;

use App\Enums\Papel;
use App\Filament\Resources\Lugares\Pages\EditLugar;
use App\Filament\Resources\Lugares\RelationManagers\PecasRelationManager;
use App\Models\Lugar;
use App\Models\Peca;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Lugares ao longo do tempo: peças de EXEMPLO (factories), nunca o arquivo real. */
class LugaresTest extends TestCase
{
    use RefreshDatabase;

    private function lugar(string $nome = 'Lugar de exemplo'): Lugar
    {
        return Lugar::create(['nome' => $nome]);
    }

    private function pecaComImagem(array $atributos = []): Peca
    {
        return Peca::factory()->create(['ficheiro' => 'pecas/exemplo/original.jpg'] + $atributos);
    }

    public function test_slug_e_unico_e_a_descricao_e_limpa(): void
    {
        $um = Lugar::create(['nome' => 'Largo de Exemplo', 'descricao' => '<p style="color:red">Texto <span>de exemplo</span></p>']);
        $dois = $this->lugar('Largo de Exemplo');

        $this->assertSame('largo-de-exemplo', $um->slug);
        $this->assertSame('largo-de-exemplo-2', $dois->slug);
        $this->assertSame('<p>Texto de exemplo</p>', $um->descricao);
    }

    public function test_percurso_segue_a_ordem_do_backoffice_e_depois_a_decada(): void
    {
        $lugar = $this->lugar();
        $semData = Peca::factory()->create(['data_texto' => null, 'titulo' => 'Exemplo sem data']);
        $anos80 = Peca::factory()->create(['data_texto' => '1985', 'titulo' => 'Exemplo dos anos 80']);
        $anos50 = Peca::factory()->create(['data_texto' => '1952', 'titulo' => 'Exemplo dos anos 50']);
        $ordenada = Peca::factory()->create(['data_texto' => '2010', 'titulo' => 'Exemplo ordenado']);
        $porPublicar = Peca::factory()->porPublicar()->create(['titulo' => 'Exemplo por publicar']);

        $lugar->pecas()->attach([$semData->id, $anos80->id]);
        $lugar->pecas()->attach($anos50, ['legenda' => 'Antes das obras (exemplo)']);
        $lugar->pecas()->attach($ordenada, ['ordem' => 1]);
        $lugar->pecas()->attach($porPublicar, ['ordem' => 2]);

        $this->assertSame([$ordenada->id, $anos50->id, $anos80->id, $semData->id], $lugar->pecasPublicadas()->pluck('id')->all());

        $this->get(route('lugar', $lugar))
            ->assertOk()
            ->assertSeeInOrder(['Exemplo ordenado', 'Antes das obras (exemplo)', 'Exemplo dos anos 50', 'Exemplo dos anos 80', 'Exemplo sem data'])
            ->assertDontSee('Exemplo por publicar');
    }

    public function test_lugar_sem_pecas_publicadas_nao_aparece(): void
    {
        $vazio = $this->lugar('Lugar vazio de exemplo');
        $vazio->pecas()->attach(Peca::factory()->porPublicar()->create());
        $visivel = $this->lugar('Lugar visível de exemplo');
        $visivel->pecas()->attach(Peca::factory()->create());

        $this->get(route('lugar', $vazio))->assertNotFound();
        $this->get('/lugar/nao-existe')->assertNotFound();
        $this->get(route('lugares'))
            ->assertOk()
            ->assertSee('Lugar visível de exemplo')
            ->assertDontSee('Lugar vazio de exemplo');
    }

    public function test_sem_lugares_mostra_estado_vazio(): void
    {
        $this->get(route('lugares'))->assertOk()->assertSee('Ainda não há lugares para mostrar');
    }

    public function test_comparacao_usa_a_primeira_e_a_ultima_e_aceita_outras(): void
    {
        $lugar = $this->lugar();
        $a = $this->pecaComImagem(['data_texto' => '1950']);
        $b = $this->pecaComImagem(['data_texto' => '1970']);
        $c = $this->pecaComImagem(['data_texto' => '1990']);
        $lugar->pecas()->attach([$a->id, $b->id, $c->id]);

        $porOmissao = $this->get(route('lugar', $lugar))->assertOk()->assertSee('Antes e depois')->viewData('antes');
        $this->assertTrue($porOmissao->is($a));

        $resposta = $this->get(route('lugar', ['lugar' => $lugar, 'antes' => $b->ref, 'depois' => 'CRV-F-9999']));
        $this->assertTrue($resposta->viewData('antes')->is($b));
        $this->assertTrue($resposta->viewData('depois')->is($c)); // ref que não é do lugar: volta à última
    }

    public function test_sem_duas_imagens_nao_ha_comparacao(): void
    {
        $lugar = $this->lugar();
        $lugar->pecas()->attach([$this->pecaComImagem()->id, Peca::factory()->create()->id]);

        $this->get(route('lugar', $lugar))->assertOk()->assertDontSee('Antes e depois');
    }

    public function test_pagina_da_peca_liga_ao_lugar(): void
    {
        $lugar = $this->lugar();
        $peca = Peca::factory()->create();
        $lugar->pecas()->attach($peca);

        $this->get(route('peca', $peca))->assertSee(route('lugar', $lugar), false);
    }

    public function test_sitemap_tem_so_os_lugares_visiveis(): void
    {
        $visivel = $this->lugar('Visível');
        $visivel->pecas()->attach(Peca::factory()->create());
        $vazio = $this->lugar('Vazio');

        $this->get('/sitemap.xml')
            ->assertSee(route('lugares'), false)
            ->assertSee(route('lugar', $visivel), false)
            ->assertDontSee(route('lugar', $vazio), false);
    }

    public function test_backoffice_junta_ordena_e_tira_pecas(): void
    {
        $this->actingAs(User::factory()->create(['papel' => Papel::Editor]));
        $lugar = $this->lugar();
        [$a, $b] = Peca::factory()->count(2)->create();

        $this->get('/admin/lugares')->assertOk();
        $this->get('/admin/lugares/create')->assertOk();
        $this->get("/admin/lugares/{$lugar->slug}/edit")->assertOk();

        $gestor = Livewire::test(PecasRelationManager::class, ['ownerRecord' => $lugar, 'pageClass' => EditLugar::class])
            ->callTableAction('attach', data: ['recordId' => $a->id, 'legenda' => 'Legenda de exemplo'])
            ->callTableAction('attach', data: ['recordId' => $b->id]);

        $this->assertSame('Legenda de exemplo', $lugar->pecas()->find($a->id)->pivot->legenda);

        $gestor->call('reorderTable', [(string) $b->id, (string) $a->id]);
        $this->assertSame([$b->id, $a->id], $lugar->pecasPublicadas()->pluck('id')->all());

        $gestor->callTableAction('detach', $a);
        $this->assertSame([$b->id], $lugar->pecas()->pluck('pecas.id')->all());
        $this->assertModelExists($a); // tirar do lugar não apaga a peça
    }
}
