<?php

namespace App\Filament\Resources\Sugestoes\Schemas;

use App\Enums\EstadoSugestao;
use App\Enums\Origem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SugestaoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->columns(2)->schema([
                    TextInput::make('nome_sugerido')->label('Nome sugerido')->required()->maxLength(255),
                    TextInput::make('alcunha_sugerida')->label('Alcunha sugerida')->maxLength(255),
                    Textarea::make('justificacao')
                        ->label('Como sabe?')
                        ->helperText('O que quem sugeriu disse para justificar.')
                        ->rows(3)
                        ->columnSpanFull(),
                    Select::make('fonte')->label('De onde veio')->options(Origem::class)->required(),
                    DatePicker::make('data')->label('Data')->native(false)->displayFormat('d/m/Y'),
                    Select::make('estado')->label('Estado')->options(EstadoSugestao::class)->required()
                        ->helperText('Para aceitar e ligar a uma pessoa, use o botão "Aceitar" na lista.'),
                    Select::make('contesta_pessoa_id')
                        ->label('Contesta')
                        ->relationship('contestaPessoa', 'nome')
                        ->disabled()
                        ->placeholder('—')
                        ->helperText('Pessoa que estava ligada ao número quando chegou a sugestão ("Não é?").'),
                ]),
                Section::make('Quem sugeriu')
                    ->description('Nunca aparece no site. O contacto é apagado automaticamente ao fim de 6 meses.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('autor_nome')->label('Nome')->maxLength(255),
                        TextInput::make('contacto')->label('Contacto')->maxLength(255),
                        Textarea::make('notas')->label('Notas internas')->rows(3)->columnSpanFull(),
                    ]),
            ]);
    }
}
