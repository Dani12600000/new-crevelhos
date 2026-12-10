<?php

namespace App\Http\Requests;

use App\Rules\PoucasLigacoes;

/** Uma memória sobre uma peça. Só aparece depois de publicada no backoffice. */
class MemoriaRequest extends ContributoRequest
{
    /** Os erros ficam à parte, para não aparecerem no diálogo do "Sabe quem é?" da mesma página. */
    protected $errorBag = 'memoria';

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
            'texto.required' => 'Escreva a sua memória, por favor.',
            'texto.min' => 'A memória é muito curta. Conte-nos um pouco mais.',
        ];
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'texto' => 'memória',
            'autor' => 'o seu nome',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('peca', $this->route('peca')).'#partilhar-memoria';
    }
}
