<?php

namespace App\Filament\Resources\Lugares;

use App\Filament\Resources\Lugares\Pages\CreateLugar;
use App\Filament\Resources\Lugares\Pages\EditLugar;
use App\Filament\Resources\Lugares\Pages\ListLugares;
use App\Filament\Resources\Lugares\RelationManagers\PecasRelationManager;
use App\Filament\Resources\Pecas\Schemas\PecaForm;
use App\Models\Lugar;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Lugares da aldeia, cada um com as peças que mostram como mudou ao longo dos anos. */
class LugarResource extends Resource
{
    protected static ?string $model = Lugar::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Arquivo';

    protected static ?string $modelLabel = 'lugar';

    protected static ?string $pluralModelLabel = 'lugares';

    protected static ?string $slug = 'lugares';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Ex.: «Palácio da Anadia», «Escola Velha». O endereço (/lugar/...) é criado a partir do nome.'),
                RichEditor::make('descricao')
                    ->label('Descrição')
                    ->toolbarButtons(PecaForm::BOTOES_TEXTO)
                    ->helperText('Opcional. Um pouco da história do lugar e do que mudou.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nome')
            ->columns([
                ImageColumn::make('capa')
                    ->label('')
                    ->state(fn (Lugar $record) => $record->pecas()->whereNotNull('ficheiro')->orderBy('ref')->first()?->urlMiniatura())
                    ->imageHeight(56),
                TextColumn::make('nome')->label('Nome')->searchable()->sortable(),
                TextColumn::make('pecas_count')->label('Peças')->counts('pecas')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('ver')
                    ->label('Ver no site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Lugar $record) => route('lugar', $record))
                    ->openUrlInNewTab(),
                DeleteAction::make()->modalDescription('As peças não são apagadas: só deixam de estar juntas neste lugar.'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PecasRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLugares::route('/'),
            'create' => CreateLugar::route('/create'),
            'edit' => EditLugar::route('/{record}/edit'),
        ];
    }
}
