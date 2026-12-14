<?php

namespace App\Filament\Resources\Sugestoes\Actions;

use App\Enums\EstadoSugestao;
use App\Models\Pessoa;
use App\Models\Sugestao;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Ações sobre uma sugestão, usadas na lista de sugestões e na página "Editar sugestão".
 *
 * - Aceitar: o número fica identificado (ligado a uma pessoa).
 * - Mostrar no site: o nome aparece como "talvez seja…", sem confirmar, para a comunidade ajudar.
 * - Rejeitar.
 */
class AcoesSugestao
{
    public static function aceitar(): Action
    {
        return Action::make('aceitar')
            ->label('Aceitar')
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->visible(fn (Sugestao $record) => $record->estado->emAberto())
            ->modalHeading(fn (Sugestao $record) => 'Aceitar "'.$record->nome_sugerido.'"')
            ->modalDescription('O número fica identificado com esta pessoa e as outras sugestões em aberto para o mesmo número passam a rejeitadas.')
            ->fillForm(fn (Sugestao $record) => ['pessoa_id' => Pessoa::where('nome', trim($record->nome_sugerido))->value('id')])
            ->schema([
                Select::make('pessoa_id')
                    ->label('Pessoa já existente')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Pessoa::where('nome', 'like', "%{$search}%")->orderBy('nome')->limit(30)->pluck('nome', 'id'))
                    ->getOptionLabelUsing(fn ($value) => Pessoa::find($value)?->nome)
                    ->helperText('Deixe vazio para criar uma pessoa nova com o nome sugerido.'),
            ])
            ->modalSubmitActionLabel('Aceitar')
            ->action(function (Sugestao $record, array $data) {
                $pessoa = $record->aceitar(filled($data['pessoa_id']) ? Pessoa::find($data['pessoa_id']) : null);
                Notification::make()->success()->title("{$record->marcacao->peca->ref}, n.º {$record->marcacao->numero}: {$pessoa->nome}")->send();
            });
    }

    public static function mostrarNoSite(): Action
    {
        return Action::make('mostrarNoSite')
            ->label('Mostrar no site sem confirmar')
            ->icon(Heroicon::OutlinedEye)
            ->color('info')
            ->visible(fn (Sugestao $record) => $record->estado === EstadoSugestao::Pendente)
            ->requiresConfirmation()
            ->modalHeading(fn (Sugestao $record) => 'Mostrar "'.$record->nomeCompleto().'" no site?')
            ->modalDescription('O número continua por identificar. No site aparece "Talvez seja…" com este nome, para quem conhece confirmar ou corrigir. Quem sugeriu e o contacto nunca aparecem.')
            ->modalSubmitActionLabel('Mostrar no site')
            ->action(function (Sugestao $record) {
                $record->mostrarNoSite();
                Notification::make()->success()->title("\"{$record->nomeCompleto()}\" aparece no site como hipótese")->send();
            });
    }

    public static function tirarDoSite(): Action
    {
        return Action::make('tirarDoSite')
            ->label('Tirar do site')
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('gray')
            ->visible(fn (Sugestao $record) => $record->estado === EstadoSugestao::NoSite)
            ->requiresConfirmation()
            ->modalDescription('O nome deixa de aparecer no site e a sugestão volta a ficar pendente.')
            ->action(fn (Sugestao $record) => $record->tirarDoSite());
    }

    public static function rejeitar(): Action
    {
        return Action::make('rejeitar')
            ->label('Rejeitar')
            ->icon(Heroicon::OutlinedXMark)
            ->color('gray')
            ->visible(fn (Sugestao $record) => $record->estado->emAberto())
            ->action(fn (Sugestao $record) => $record->rejeitar());
    }
}
