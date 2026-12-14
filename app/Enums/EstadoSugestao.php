<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EstadoSugestao: string implements HasColor, HasLabel
{
    case Pendente = 'pendente';
    /** Revista e mostrada no site como "talvez seja…", mas o número ainda não está identificado. */
    case NoSite = 'no_site';
    case Aceite = 'aceite';
    case Rejeitada = 'rejeitada';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::NoSite => 'No site, por confirmar',
            self::Aceite => 'Aceite',
            self::Rejeitada => 'Rejeitada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendente => 'warning',
            self::NoSite => 'info',
            self::Aceite => 'success',
            self::Rejeitada => 'gray',
        };
    }

    /** Ainda por decidir: pendente ou mostrada no site sem estar confirmada. */
    public function emAberto(): bool
    {
        return in_array($this, [self::Pendente, self::NoSite], true);
    }

    /** @return list<self> */
    public static function abertos(): array
    {
        return [self::Pendente, self::NoSite];
    }
}
