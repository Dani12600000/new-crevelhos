<?php

namespace App\Http\Requests;

use App\Rules\PoucasLigacoes;

/** Uma correção ou informação a mais sobre a ficha de uma peça. Nunca aparece no site. */
class CorrecaoRequest extends ContributoRequest
{
    public function rules(): array
    {
        return [
            'texto' => ['required', 'string', 'min:10', 'max:3000', new PoucasLigacoes(2)],
            'autor' => ['nullable', 'string', 'max:120', new PoucasLigacoes],
            ...$this->regrasContacto(),
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'texto.required' => 'Escreva o que quer corrigir ou acrescentar, por favor.',
            'texto.min' => 'O texto é muito curto. Conte-nos um pouco mais.',
        ];
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'texto' => 'correção',
            'autor' => 'o seu nome',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('peca.correcao', $this->route('peca')).'#formulario';
    }
}
