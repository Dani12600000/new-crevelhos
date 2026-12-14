<?php

namespace App\Filament\Resources\Lugares\RelationManagers;

use App\Filament\Resources\Pecas\PecaResource;
use App\Models\Lugar;
use App\Models\Peca;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * As peças do lugar, pela ordem em que aparecem no site (da mais antiga à mais recente).
 * "Ordenar" permite arrastar as peças: útil porque muitas fotografias não têm data.
 */
class PecasRelationManager extends RelationManager
{
    protected static string $relationship = 'pecas';

    // O Filament adivinharia "lugars" (plural inglês).
    protected static ?string $inverseRelationship = 'lugares';

    protected static ?string $title = 'Peças ao longo do tempo';

    protected static ?string $modelLabel = 'peça';

    protected static ?string $pluralModelLabel = 'peças';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            self::campoLegenda(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('ref')
            ->description('Arraste as peças com «Ordenar» para as pôr da mais antiga à mais recente. As que não forem ordenadas ficam no fim, pela década.')
            ->defaultSort(fn (Builder $query) => Lugar::ordenarPecas($query))
            ->reorderable('ordem')
            ->paginated(false)
            ->columns([
                ImageColumn::make('miniatura')
                    ->label('')
                    ->state(fn (Peca $record) => $record->urlMiniatura())
                    ->imageHeight(56),
                TextColumn::make('ref')->label('Ref.')->fontFamily(FontFamily::Mono),
                TextColumn::make('titulo_exibicao')->label('Título')->wrap(),
                TextColumn::make('data_texto')->label('Data')->placeholder('Sem data'),
                TextColumn::make('legenda')->label('Legenda no lugar')->placeholder('—')->wrap(),
                IconColumn::make('publicado')->label('Publicada')->boolean(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Juntar peça')
                    ->modalHeading('Juntar uma peça a este lugar')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['ref', 'titulo', 'descricao', 'local'])
                    ->recordTitle(fn (Peca $record) => $record->ref.' · '.$record->titulo_exibicao.($record->data_texto ? ' ('.$record->data_texto.')' : ''))
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect()->label('Peça'),
                        self::campoLegenda(),
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('Legenda')->modalHeading('Legenda da peça neste lugar'),
                Action::make('abrir')
                    ->label('Abrir peça')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Peca $record) => PecaResource::getUrl('edit', ['record' => $record])),
                DetachAction::make()->label('Tirar do lugar'),
            ])
            ->toolbarActions([
                DetachBulkAction::make()->label('Tirar do lugar'),
            ]);
    }

    private static function campoLegenda(): TextInput
    {
        return TextInput::make('legenda')
            ->label('Legenda neste lugar')
            ->maxLength(255)
            ->helperText('Opcional. Ex.: «Antes das obras», «Depois do restauro». Aparece no site por baixo da data.');
    }
}
