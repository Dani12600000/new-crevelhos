<?php

namespace App\Models;

use App\Enums\Origem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** RGPD: um pedido para retirar alguém do arquivo. Nunca aparece no site. */
#[Fillable(['requerente', 'contacto', 'origem', 'data_pedido', 'peca_id', 'pessoa_id', 'marcacao_id', 'pedido', 'acao_tomada', 'data_resolucao'])]
class PedidoRemocao extends Model
{
    protected $table = 'pedidos_remocao';

    protected function casts(): array
    {
        return [
            'data_pedido' => 'date',
            'data_resolucao' => 'date',
            'origem' => Origem::class,
        ];
    }

    public function peca(): BelongsTo
    {
        return $this->belongsTo(Peca::class);
    }

    public function pessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class);
    }

    public function marcacao(): BelongsTo
    {
        return $this->belongsTo(Marcacao::class);
    }

    public function estaResolvido(): bool
    {
        return $this->data_resolucao !== null;
    }

    /** A peça do pedido ou, se só se indicou o número, a peça desse número. */
    public function pecaAlvo(): ?Peca
    {
        return $this->peca ?? $this->marcacao?->peca;
    }

    /** A pessoa do pedido ou, se só se indicou o número, a pessoa ligada a esse número. */
    public function pessoaAlvo(): ?Pessoa
    {
        return $this->pessoa ?? $this->marcacao?->pessoa;
    }

    /**
     * Os números a esconder: o número indicado ou, sem ele, os números
     * da pessoa na peça indicada. Só os que ainda estão visíveis.
     *
     * @return Collection<int, Marcacao>
     */
    public function marcacoesAlvo(): Collection
    {
        if ($this->marcacao) {
            $marcacoes = collect([$this->marcacao]);
        } elseif ($this->pessoa && $this->peca) {
            $marcacoes = $this->peca->marcacoes()->where('pessoa_id', $this->pessoa_id)->get();
        } else {
            $marcacoes = collect();
        }

        return $marcacoes->reject(fn (Marcacao $m) => $m->oculta)->sortBy('numero')->values();
    }

    public function esconderMarcacoes(bool $resolver = false): void
    {
        $marcacoes = $this->marcacoesAlvo();
        if ($marcacoes->isEmpty()) {
            return;
        }

        $marcacoes->each->update(['oculta' => true]);
        $numeros = $marcacoes->map(fn (Marcacao $m) => 'n.º '.$m->numero.' da '.$m->peca->ref)->implode(', ');

        $this->registar(($marcacoes->count() > 1 ? 'Números escondidos no site: ' : 'Número escondido no site: ').$numeros.'.', $resolver);
    }

    public function esconderPessoa(bool $resolver = false): void
    {
        $pessoa = $this->pessoaAlvo();
        if (! $pessoa || $pessoa->oculta) {
            return;
        }

        $pessoa->update(['oculta' => true]);
        $this->registar('Pessoa escondida em todo o site: '.$pessoa->nome.'.', $resolver);
    }

    public function despublicarPeca(bool $resolver = false): void
    {
        $peca = $this->pecaAlvo();
        if (! $peca || ! $peca->publicado) {
            return;
        }

        $peca->update(['publicado' => false]);
        $this->registar('Peça retirada do site: '.$peca->ref.'.', $resolver);
    }

    public function resolver(?string $nota = null): void
    {
        $this->registar(filled($nota) ? trim($nota) : 'Pedido dado como resolvido.', true);
    }

    /** Acrescenta uma linha datada a "O que se fez" (não apaga o que lá estava) e, se pedido, dá-o como resolvido. */
    public function registar(string $acao, bool $resolver = false): void
    {
        $this->acao_tomada = collect([$this->acao_tomada, now()->format('d/m/Y').': '.$acao])->filter()->implode("\n");

        if ($resolver && ! $this->estaResolvido()) {
            $this->data_resolucao = now();
        }

        $this->save();
    }
}
