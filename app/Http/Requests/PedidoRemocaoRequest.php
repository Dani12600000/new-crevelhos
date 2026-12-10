<?php

namespace App\Http\Requests;

use App\Rules\PoucasLigacoes;
use Illuminate\Validation\Rule;

/** RGPD: pedido para retirar alguém de uma fotografia. O contacto é obrigatório, para se poder responder. */
class PedidoRemocaoRequest extends ContributoRequest
{
    protected function prepareForValidation(): void
    {
        // "crv-f-0038" → "CRV-F-0038"
        if (filled($this->input('peca'))) {
            $this->merge(['peca' => mb_strtoupper((string) $this->input('peca'))]);
        }
    }

    public function rules(): array
    {
        return [
            'requerente' => ['required', 'string', 'max:120', new PoucasLigacoes],
            ...$this->regrasContacto(obrigatorio: true),
            'peca' => ['nullable', 'string', Rule::exists('pecas', 'ref')->where('publicado', true)],
            'numero' => ['nullable', 'integer', 'min:1', 'max:999'],
            'pedido' => ['required', 'string', 'max:3000', new PoucasLigacoes(2)],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'requerente.required' => 'Diga-nos o seu nome, por favor.',
            'contacto.required' => 'Precisamos de um email ou telefone para lhe responder.',
            'peca.exists' => 'Não encontrámos essa referência. Confira-a ou deixe o campo vazio e explique no texto.',
            'numero.integer' => 'O número é o que aparece na fotografia (1, 2, 3…).',
            'pedido.required' => 'Explique-nos o que quer que retiremos, por favor.',
        ];
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'requerente' => 'o seu nome',
            'peca' => 'referência da peça',
            'numero' => 'número',
            'pedido' => 'pedido',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('privacidade').'#pedido';
    }
}
