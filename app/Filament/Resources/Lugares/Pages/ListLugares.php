<?php

namespace App\Filament\Resources\Lugares\Pages;

use App\Filament\Resources\Lugares\LugarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLugares extends ListRecords
{
    protected static string $resource = LugarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
