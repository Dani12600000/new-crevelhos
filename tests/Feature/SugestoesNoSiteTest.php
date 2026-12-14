<?php

namespace Tests\Feature;

use App\Enums\EstadoSugestao;
use App\Enums\Origem;
use App\Enums\Papel;
use App\Filament\Resources\Pecas\Pages\MarcacoesPeca;
use App\Filament\Resources\Sugestoes\Pages\EditSugestao;
use App\Filament\Resources\Sugestoes\Pages\ListSugestoes;
use App\Models\Marcacao;
use App\Models\Peca;
use App\Models\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Aceitar uma sugestão na página dela e mostrar um nome no site como hipótese
 * ("Há quem diga que é…") sem identificar o número. Só dados de exemplo.
 */
class SugestoesNoSiteTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        return User::factory()->create(['papel' => Papel::Editor]);
    }

    public function test_sugestao_no_site_aparece_como_hipotese_sem_identificar_o_numero(): void
    {
        Storage::fake('public');
        $peca = Peca::factory()->create(['ficheiro' => 'pecas/exemplo/original.jpg']);
        $marcacao = Marcacao::factory()->for($peca)->create();
        $mostrada = $marcacao->sugestoes()->create([
            'nome_sugerido' => 'Nome de exemplo A', 'alcunha_sugerida' => 'Alcunha de exemplo',
            'autor_nome' => 'Autor de exemplo', 'contacto' => 'exemplo@exemplo.pt', 'fonte' => Origem::Site,
        ]);
        $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome de exemplo B', 'fonte' => Origem::Folha]);

        $mostrada->mostrarNoSite();

        $this->assertSame(EstadoSugestao::NoSite, $mostrada->fresh()->estado);
        $this->assertNull($marcacao->fresh()->pessoa_id);

        // A hipótese aparece; a pendente, quem sugeriu e o contacto não.
        $this->get(route('peca', $peca))->assertOk()
            ->assertSee('Há quem diga que é')
            ->assertSee('Nome de exemplo A (Alcunha de exemplo)')
            ->assertSee('Talvez seja Nome de exemplo A (Alcunha de exemplo)?')
            ->assertDontSee('Nome de exemplo B')
            ->assertDontSee('Autor de exemplo')
            ->assertDontSee('exemplo@exemplo.pt');

        $this->get(route('peca.identificar', [$peca, $marcacao->numero]))->assertOk()
            ->assertSee('ainda não está confirmado')
            ->assertSee('Nome de exemplo A (Alcunha de exemplo)');

        // Continua em "Quem é quem?", porque ainda não está identificado.
        $this->get(route('quem-e-quem'))->assertOk()->assertSee('Talvez Nome de exemplo A (Alcunha de exemplo)?');

        // Tirar do site volta a pô-la pendente e deixa de aparecer.
        $mostrada->fresh()->tirarDoSite();
        $this->assertSame(EstadoSugestao::Pendente, $mostrada->fresh()->estado);
        $this->get(route('peca', $peca))->assertDontSee('Nome de exemplo A');
    }

    public function test_aceitar_outra_sugestao_tira_as_hipoteses_do_site(): void
    {
        $marcacao = Marcacao::factory()->create();
        $hipotese = $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome de exemplo A', 'fonte' => Origem::Folha]);
        $hipotese->mostrarNoSite();
        $boa = $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome de exemplo B', 'fonte' => Origem::Folha]);

        $this->assertTrue($marcacao->temSugestoesEmConflito());

        $boa->aceitar();

        $this->assertSame(EstadoSugestao::Rejeitada, $hipotese->fresh()->estado);
        $this->get(route('peca', $marcacao->peca))->assertSee('Nome de exemplo B')->assertDontSee('Nome de exemplo A');
    }

    public function test_pagina_da_sugestao_aceita_e_grava_antes_o_nome_corrigido(): void
    {
        $marcacao = Marcacao::factory()->create();
        $sugestao = $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome com gralha', 'fonte' => Origem::Site]);
        $this->actingAs($this->editor());

        Livewire::test(EditSugestao::class, ['record' => $sugestao->id])
            ->assertActionVisible('aceitar')
            ->assertActionVisible('mostrarNoSite')
            ->fillForm(['nome_sugerido' => 'Nome de exemplo corrigido'])
            ->callAction('aceitar', ['pessoa_id' => null])
            ->assertHasNoFormErrors()
            ->assertActionHidden('aceitar')
            ->assertSchemaStateSet(['estado' => EstadoSugestao::Aceite]);

        $pessoa = Pessoa::sole();
        $this->assertSame('Nome de exemplo corrigido', $pessoa->nome);
        $this->assertSame($pessoa->id, $marcacao->fresh()->pessoa_id);
        $this->assertSame(EstadoSugestao::Aceite, $sugestao->fresh()->estado);
    }

    public function test_pagina_da_sugestao_mostra_no_site_e_tira(): void
    {
        $marcacao = Marcacao::factory()->create();
        $sugestao = $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome de exemplo', 'fonte' => Origem::Site]);
        $this->actingAs($this->editor());

        $pagina = Livewire::test(EditSugestao::class, ['record' => $sugestao->id])
            ->callAction('mostrarNoSite')
            ->assertActionHidden('mostrarNoSite')
            ->assertActionVisible('tirarDoSite')
            ->assertActionVisible('aceitar');

        $this->assertSame(EstadoSugestao::NoSite, $sugestao->fresh()->estado);
        $this->assertNull($marcacao->fresh()->pessoa_id);

        $pagina->callAction('tirarDoSite');
        $this->assertSame(EstadoSugestao::Pendente, $sugestao->fresh()->estado);
    }

    public function test_estado_aceite_nao_se_escolhe_a_mao(): void
    {
        $marcacao = Marcacao::factory()->create();
        $sugestao = $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome de exemplo', 'fonte' => Origem::Site]);
        $this->actingAs($this->editor());

        Livewire::test(EditSugestao::class, ['record' => $sugestao->id])
            ->fillForm(['estado' => EstadoSugestao::Aceite->value])
            ->call('save')
            ->assertHasFormErrors(['estado']);

        $this->assertSame(EstadoSugestao::Pendente, $sugestao->fresh()->estado);
    }

    public function test_lista_e_editor_de_marcacoes_mostram_no_site(): void
    {
        $peca = Peca::factory()->create(['ficheiro' => 'pecas/exemplo/original.jpg']);
        $marcacao = Marcacao::factory()->for($peca)->create();
        $a = $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome de exemplo A', 'fonte' => Origem::Site]);
        $b = $marcacao->sugestoes()->create(['nome_sugerido' => 'Nome de exemplo B', 'fonte' => Origem::Site]);
        $this->actingAs($this->editor());

        Livewire::test(ListSugestoes::class)->callTableAction('mostrarNoSite', $a);
        $this->assertSame(EstadoSugestao::NoSite, $a->fresh()->estado);

        Livewire::test(MarcacoesPeca::class, ['record' => $peca->ref])
            ->callAction('mostrarSugestaoNoSite', [], ['sugestao' => $b->id]);
        $this->assertSame(EstadoSugestao::NoSite, $b->fresh()->estado);

        $this->assertSame('Nome de exemplo A ou Nome de exemplo B', $marcacao->fresh()->nomesSugeridos());
    }
}
