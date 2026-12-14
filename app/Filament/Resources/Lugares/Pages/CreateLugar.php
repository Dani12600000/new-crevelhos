<?php

namespace App\Filament\Resources\Lugares\Pages;

use App\Filament\Resources\Lugares\LugarResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLugar extends CreateRecord
{
    protected static string $resource = LugarResource::class;

    // Depois de criar, abre a edição para juntar as peças (a lista fica por baixo do formulário).
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
