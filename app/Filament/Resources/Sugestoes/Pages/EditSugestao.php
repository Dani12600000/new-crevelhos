<?php

namespace App\Filament\Resources\Sugestoes\Pages;

use App\Filament\Resources\Pecas\PecaResource;
use App\Filament\Resources\Sugestoes\Actions\AcoesSugestao;
use App\Filament\Resources\Sugestoes\SugestaoResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditSugestao extends EditRecord
{
    protected static string $resource = SugestaoResource::class;

    protected function getHeaderActions(): array
    {
        // Grava primeiro o que estiver escrito no formulário (por exemplo, um nome corrigido),
        // para o "Aceitar" e o "Mostrar no site" usarem o nome certo.
        $gravarAntes = fn (self $livewire) => $livewire->save(shouldRedirect: false, shouldSendSavedNotification: false);
        $atualizarEstado = fn (self $livewire) => $livewire->refreshFormData(['estado']);

        return [
            AcoesSugestao::aceitar()->before($gravarAntes)->after($atualizarEstado),
            AcoesSugestao::mostrarNoSite()->before($gravarAntes)->after($atualizarEstado),
            AcoesSugestao::tirarDoSite()->after($atualizarEstado),
            AcoesSugestao::rejeitar()->before($gravarAntes)->after($atualizarEstado),
            ActionGroup::make([
                Action::make('abrir')
                    ->label('Abrir a foto')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->url(fn () => PecaResource::getUrl('marcacoes', ['record' => $this->record->marcacao->peca])),
                DeleteAction::make(),
            ]),
        ];
    }
}
