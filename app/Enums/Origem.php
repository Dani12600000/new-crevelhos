<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** De onde veio uma sugestão de nome, uma memória ou um pedido de remoção. */
enum Origem: string implements HasLabel
{
    case Folha = 'folha';
    case Email = 'email';
    case Conversa = 'conversa';
    case Site = 'site';
    case Outra = 'outra';

    public function getLabel(): string
    {
        return match ($this) {
            self::Folha => 'Folha do café',
            self::Email => 'Email',
            self::Conversa => 'Conversa',
            self::Site => 'Site',
            self::Outra => 'Outra',
        };
    }
}
