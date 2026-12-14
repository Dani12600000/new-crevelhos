<?php

namespace App\Filament\Resources\Lugares\Pages;

use App\Filament\Resources\Lugares\LugarResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditLugar extends EditRecord
{
    protected static string $resource = LugarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ver')
                ->label('Ver no site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn () => route('lugar', $this->getRecord()))
                ->openUrlInNewTab(),
            DeleteAction::make()->modalDescription('As peças não são apagadas: só deixam de estar juntas neste lugar.'),
        ];
    }
}
