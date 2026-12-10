<?php

namespace App\Http\Requests;

use App\Rules\PoucasLigacoes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base dos formulários do site. Ninguém precisa de sessão para contribuir:
 * tudo entra como pendente e é revisto no backoffice antes de aparecer.
 */
abstract class ContributoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Não é preciso fazer trim: o middleware TrimStrings do Laravel já o faz
    // e o ConvertEmptyStringsToNull transforma campos vazios em null.

    /** Regras do contacto (opcional ou obrigatório) e da autorização para o guardar. */
    protected function regrasContacto(bool $obrigatorio = false): array
    {
        return [
            'contacto' => [$obrigatorio ? 'required' : 'nullable', 'string', 'max:190', new PoucasLigacoes],
            // Só se pede autorização quando a pessoa deixa um contacto.
            'autorizo' => [Rule::when(filled($this->input('contacto')), ['accepted'])],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Preencha o campo :attribute, por favor.',
            'max' => 'O campo :attribute é demasiado comprido (máximo :max caracteres).',
            'autorizo.accepted' => 'Para guardarmos o seu contacto, marque a caixa a autorizar. Se preferir, apague o contacto.',
        ];
    }

    public function attributes(): array
    {
        return [
            'contacto' => 'contacto',
            'autorizo' => 'autorização',
        ];
    }
}
