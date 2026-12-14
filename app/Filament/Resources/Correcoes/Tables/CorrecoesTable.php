<?php

namespace App\Filament\Resources\Correcoes\Tables;

use App\Enums\Origem;
use App\Filament\Resources\Pecas\PecaResource;
use App\Models\Correcao;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CorrecoesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('peca'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('peca.ref')->label('Peça')->fontFamily(FontFamily::Mono)->searchable()
                    ->url(fn (Correcao $record) => PecaResource::getUrl('edit', ['record' => $record->peca]))
                    ->openUrlInNewTab(),
                TextColumn::make('texto')->label('O que nos disseram')->limit(120)->wrap()->searchable(),
                TextColumn::make('autor')->label('Quem escreveu')->placeholder('Anónimo')->searchable(),
                TextColumn::make('contacto')->label('Contacto')->placeholder('—')->searchable()->toggleable(),
                TextColumn::make('origem')->label('Origem')->badge()->color('gray')->placeholder('—'),
                TextColumn::make('data')->label('Data')->date('d/m/Y')->sortable(),
                TextColumn::make('tratada_em')->label('Tratada em')->date('d/m/Y')->placeholder('Por tratar')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('tratada')->label('Estado')
                    ->trueLabel('Tratadas')->falseLabel('Por tratar')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('tratada_em'),
                        false: fn (Builder $q) => $q->whereNull('tratada_em'),
                    )
                    ->default(false),
                SelectFilter::make('origem')->label('Origem')->options(Origem::class),
            ])
            ->recordActions([
                Action::make('tratar')->label('Tratada')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (Correcao $record) => ! $record->estaTratada())
                    ->action(fn (Correcao $record) => $record->update(['tratada_em' => today()])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
