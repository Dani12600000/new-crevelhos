<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Recusa textos com mais ligações (http://, www.) do que o permitido: é o sinal mais comum de spam. */
class PoucasLigacoes implements ValidationRule
{
    public function __construct(private int $maximo = 0) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ligacoes = preg_match_all('~(https?://|www\.)~i', (string) $value);

        if ($ligacoes > $this->maximo) {
            $fail($this->maximo === 0
                ? 'O campo :attribute não pode ter ligações (endereços de sites).'
                : 'O campo :attribute tem demasiadas ligações (endereços de sites).');
        }
    }
}
