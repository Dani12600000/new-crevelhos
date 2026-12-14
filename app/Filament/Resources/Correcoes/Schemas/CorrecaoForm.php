<?php

namespace App\Filament\Resources\Correcoes\Schemas;

use App\Enums\Origem;
use App\Models\Peca;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CorrecaoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Correção')->columnSpan(['lg' => 2])->columns(2)->schema([
                    Select::make('peca_id')
                        ->label('Peça')
                        ->relationship('peca', 'ref')
                        ->getOptionLabelFromRecordUsing(fn (Peca $record) => $record->ref.' · '.$record->titulo_exibicao)
                        ->searchable(['ref', 'titulo'])
                        ->required()
                        ->columnSpanFull(),
                    Textarea::make('texto')
                        ->label('O que nos disseram')
                        ->helperText('Nunca aparece no site. Confirme a informação antes de mudar a ficha da peça.')
                        ->rows(6)
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('autor')->label('Quem escreveu')->maxLength(255)->placeholder('Anónimo'),
                    Select::make('origem')->label('De onde veio')->options(Origem::class)->default(Origem::Conversa)->required(),
                    DatePicker::make('data')->label('Data')->native(false)->displayFormat('d/m/Y')->default(now()),
                    TextInput::make('contacto')
                        ->label('Contacto de quem escreveu')
                        ->maxLength(255)
                        ->helperText('Nunca aparece no site. É apagado automaticamente ao fim de 6 meses.'),
                ]),
                Section::make('O que se fez')->columnSpan(['lg' => 1])->schema([
                    Textarea::make('notas')
                        ->label('Notas (internas)')
                        ->helperText('Por exemplo: «Data corrigida para 1958» ou «Não confirmado».')
                        ->rows(4),
                    DatePicker::make('tratada_em')
                        ->label('Tratada em')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->helperText('Vazio enquanto estiver por tratar.'),
                ]),
            ]);
    }
}
