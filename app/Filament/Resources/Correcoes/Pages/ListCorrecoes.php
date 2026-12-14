<?php

namespace App\Filament\Resources\Correcoes\Pages;

use App\Filament\Resources\Correcoes\CorrecaoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCorrecoes extends ListRecords
{
    protected static string $resource = CorrecaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
