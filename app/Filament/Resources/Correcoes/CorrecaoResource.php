<?php

namespace App\Filament\Resources\Correcoes;

use App\Filament\Resources\Correcoes\Pages\CreateCorrecao;
use App\Filament\Resources\Correcoes\Pages\EditCorrecao;
use App\Filament\Resources\Correcoes\Pages\ListCorrecoes;
use App\Filament\Resources\Correcoes\Schemas\CorrecaoForm;
use App\Filament\Resources\Correcoes\Tables\CorrecoesTable;
use App\Models\Correcao;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Correções e informação a mais sobre a ficha das peças ("Tem uma correção?"). Nunca aparecem no site. */
class CorrecaoResource extends Resource
{
    protected static ?string $model = Correcao::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Arquivo';

    protected static ?string $modelLabel = 'correção';

    protected static ?string $pluralModelLabel = 'correções';

    protected static ?string $slug = 'correcoes';

    public static function getNavigationBadge(): ?string
    {
        $porTratar = Correcao::whereNull('tratada_em')->count();

        return $porTratar > 0 ? (string) $porTratar : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return CorrecaoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CorrecoesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCorrecoes::route('/'),
            'create' => CreateCorrecao::route('/create'),
            'edit' => EditCorrecao::route('/{record}/edit'),
        ];
    }
}
