<?php

namespace App\Http\Requests;

use App\Rules\PoucasLigacoes;

/** "Sabe quem é?": um nome sugerido para um número de uma fotografia. */
class IdentificarRequest extends ContributoRequest
{
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120', new PoucasLigacoes],
            'alcunha' => ['nullable', 'string', 'max:80', new PoucasLigacoes],
            'justificacao' => ['nullable', 'string', 'max:2000', new PoucasLigacoes(1)],
            'autor_nome' => ['nullable', 'string', 'max:120', new PoucasLigacoes],
            ...$this->regrasContacto(),
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'nome.required' => 'Escreva o nome da pessoa, por favor.',
        ];
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'nome' => 'nome',
            'alcunha' => 'alcunha',
            'justificacao' => '"como sabe"',
            'autor_nome' => 'o seu nome',
        ];
    }

    /** Se houver erros, volta à página própria do número (funciona com e sem JavaScript). */
    protected function getRedirectUrl(): string
    {
        return route('peca.identificar', [$this->route('peca'), $this->route('numero')]).'#formulario';
    }
}
