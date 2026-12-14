<?php

namespace App\Models;

use App\Enums\Origem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma correção ou informação a mais sobre a ficha de uma peça (data, local, autor, quem cedeu...).
 * Nunca aparece no site: quem cataloga lê-a, corrige a ficha e dá-a como tratada.
 */
#[Fillable(['peca_id', 'texto', 'autor', 'contacto', 'origem', 'data', 'notas', 'tratada_em'])]
class Correcao extends Model
{
    protected $table = 'correcoes';

    protected function casts(): array
    {
        return [
            'origem' => Origem::class,
            'data' => 'date',
            'tratada_em' => 'date',
        ];
    }

    public function peca(): BelongsTo
    {
        return $this->belongsTo(Peca::class);
    }

    public function estaTratada(): bool
    {
        return $this->tratada_em !== null;
    }
}
