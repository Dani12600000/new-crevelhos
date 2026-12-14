<?php

namespace App\Filament\Resources\Sugestoes\Tables;

use App\Enums\EstadoSugestao;
use App\Enums\Origem;
use App\Filament\Resources\Pecas\PecaResource;
use App\Filament\Resources\Sugestoes\Actions\AcoesSugestao;
use App\Models\Sugestao;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SugestoesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['marcacao.peca', 'marcacao.pessoa', 'contestaPessoa']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ViewColumn::make('recorte')->label('')->view('filament.colunas.recorte'),
                TextColumn::make('marcacao.peca.ref')->label('Peça')->fontFamily(FontFamily::Mono)->searchable(),
                TextColumn::make('marcacao.numero')->label('N.º'),
                TextColumn::make('nome_sugerido')
                    ->label('Nome sugerido')
                    ->searchable()
                    ->weight('bold')
                    ->formatStateUsing(fn (Sugestao $record, string $state) => $record->alcunha_sugerida ? "{$state} ({$record->alcunha_sugerida})" : $state)
                    // O "como sabe?" de quem sugeriu, por baixo do nome.
                    ->description(fn (Sugestao $record) => $record->justificacao ? '«'.str($record->justificacao)->limit(120).'»' : null)
                    ->wrap(),
                TextColumn::make('contestaPessoa.nome')
                    ->label('Contesta')
                    ->badge()
                    ->color('danger')
                    ->placeholder('—')
                    ->tooltip('Quem sugeriu acha que o número não é esta pessoa')
                    ->toggleable(),
                TextColumn::make('marcacao.pessoa.nome')->label('Já ligado a')->placeholder('ninguém')->toggleable(),
                TextColumn::make('autor_nome')->label('Quem sugeriu')->placeholder('—')->searchable()->toggleable(),
                TextColumn::make('contacto')->label('Contacto')->placeholder('—')->searchable()->toggleable(),
                IconColumn::make('conflito')
                    ->label('Conflito')
                    ->state(fn (Sugestao $record) => $record->estado->emAberto() && $record->marcacao->temSugestoesEmConflito())
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedExclamationTriangle)
                    ->trueColor('warning')
                    ->falseIcon(null)
                    ->tooltip(fn (bool $state) => $state ? 'Há sugestões diferentes para este número' : null),
                TextColumn::make('fonte')->label('Fonte')->badge()->color('gray'),
                TextColumn::make('data')->label('Data')->date('d/m/Y')->sortable(),
                TextColumn::make('estado')->label('Estado')->badge(),
            ])
            ->filters([
                SelectFilter::make('estado')->label('Estado')->options(EstadoSugestao::class)->default(EstadoSugestao::Pendente->value),
                SelectFilter::make('fonte')->label('Fonte')->options(Origem::class),
            ])
            ->recordActions([
                AcoesSugestao::aceitar(),
                AcoesSugestao::mostrarNoSite()->label('No site'),
                AcoesSugestao::tirarDoSite(),
                AcoesSugestao::rejeitar(),
                Action::make('abrir')
                    ->label('Abrir a foto')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->color('gray')
                    ->url(fn (Sugestao $record) => PecaResource::getUrl('marcacoes', ['record' => $record->marcacao->peca])),
                EditAction::make()->iconButton(),
            ])
            ->emptyStateHeading('Sem sugestões')
            ->emptyStateDescription('As sugestões chegam pelo site ("Sabe quem é?") ou registam-se na página "Marcar pessoas" de cada fotografia.');
    }
}
