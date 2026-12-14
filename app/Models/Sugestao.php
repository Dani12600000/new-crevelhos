<?php

namespace App\Models;

use App\Enums\EstadoSugestao;
use App\Enums\Origem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** Um nome sugerido para um número (ex.: escrito na folha do café). */
#[Fillable(['marcacao_id', 'nome_sugerido', 'alcunha_sugerida', 'justificacao', 'autor_nome', 'contacto', 'contesta_pessoa_id', 'fonte', 'data', 'estado', 'notas'])]
class Sugestao extends Model
{
    protected $table = 'sugestoes';

    protected $attributes = [
        'estado' => 'pendente',
        'fonte' => 'folha',
    ];

    protected function casts(): array
    {
        return [
            'fonte' => Origem::class,
            'estado' => EstadoSugestao::class,
            'data' => 'date',
        ];
    }

    public function marcacao(): BelongsTo
    {
        return $this->belongsTo(Marcacao::class);
    }

    /** "Não é esta pessoa?": quem estava ligado ao número quando a sugestão chegou. */
    public function contestaPessoa(): BelongsTo
    {
        return $this->belongsTo(Pessoa::class, 'contesta_pessoa_id');
    }

    /**
     * Aceita esta sugestão: liga o número a uma pessoa (existente ou nova)
     * e marca as outras sugestões em aberto (pendentes ou no site) do mesmo número como rejeitadas.
     */
    public function aceitar(?Pessoa $pessoa = null): Pessoa
    {
        return DB::transaction(function () use ($pessoa) {
            $pessoa ??= Pessoa::create([
                'nome' => trim($this->nome_sugerido),
                'alcunha' => filled($this->alcunha_sugerida) ? trim($this->alcunha_sugerida) : null,
            ]);

            $this->marcacao->update(['pessoa_id' => $pessoa->id]);
            $this->update(['estado' => EstadoSugestao::Aceite]);

            Sugestao::where('marcacao_id', $this->marcacao_id)
                ->whereKeyNot($this->id)
                ->whereIn('estado', EstadoSugestao::abertos())
                ->update(['estado' => EstadoSugestao::Rejeitada]);

            return $pessoa;
        });
    }

    public function rejeitar(): void
    {
        $this->update(['estado' => EstadoSugestao::Rejeitada]);
    }

    /**
     * Mostra o nome no site como "talvez seja…", sem ligar o número a ninguém:
     * a comunidade vê a hipótese e pode confirmá-la ou corrigi-la.
     */
    public function mostrarNoSite(): void
    {
        $this->update(['estado' => EstadoSugestao::NoSite]);
    }

    /** Tira a hipótese do site e volta a pô-la na fila das pendentes. */
    public function tirarDoSite(): void
    {
        $this->update(['estado' => EstadoSugestao::Pendente]);
    }

    /** "Nome (alcunha)", como aparece no site. */
    public function nomeCompleto(): string
    {
        return trim($this->nome_sugerido).(filled($this->alcunha_sugerida) ? ' ('.trim($this->alcunha_sugerida).')' : '');
    }
}
