<?php

namespace App\Filament\Resources\Correcoes\Pages;

use App\Filament\Resources\Correcoes\CorrecaoResource;
use App\Filament\Resources\Pecas\PecaResource;
use App\Models\Correcao;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCorrecao extends EditRecord
{
    protected static string $resource = CorrecaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Abre a ficha noutro separador, para corrigir com a mensagem à vista.
            Action::make('editarPeca')->label('Editar a peça')->icon(Heroicon::OutlinedPencil)->color('gray')
                ->url(fn (Correcao $record) => PecaResource::getUrl('edit', ['record' => $record->peca]))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
