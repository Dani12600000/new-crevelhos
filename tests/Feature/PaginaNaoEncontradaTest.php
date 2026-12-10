<?php

namespace Tests\Feature;

use App\Models\Peca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginaNaoEncontradaTest extends TestCase
{
    use RefreshDatabase;

    public function test_endereco_inexistente_mostra_a_pagina_404_do_site(): void
    {
        $this->get('/uma-pagina-que-nao-existe')
            ->assertNotFound()
            ->assertSee('Esta peça ainda não está no arquivo')
            ->assertSee('/uma-pagina-que-nao-existe')
            ->assertSee(route('arquivo'), false);
    }

    public function test_peca_inexistente_mostra_a_referencia_pedida(): void
    {
        $this->get('/peca/crv-f-9999')
            ->assertNotFound()
            ->assertSee('CRV-F-9999');
    }

    public function test_sugere_so_pecas_publicadas(): void
    {
        $publicada = Peca::factory()->create(['publicado' => true]);
        $rascunho = Peca::factory()->create(['publicado' => false]);

        $this->get('/nada-aqui')
            ->assertNotFound()
            ->assertSee($publicada->ref)
            ->assertDontSee($rascunho->ref);
    }
}
