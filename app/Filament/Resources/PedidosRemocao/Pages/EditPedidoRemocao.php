<?php

namespace App\Filament\Resources\PedidosRemocao\Pages;

use App\Filament\Resources\Pecas\PecaResource;
use App\Filament\Resources\PedidosRemocao\PedidoRemocaoResource;
use App\Filament\Resources\Pessoas\PessoaResource;
use App\Models\Marcacao;
use App\Models\PedidoRemocao;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * Além de registar o pedido, deixa agir sobre ele sem sair da página: esconder o número,
 * a pessoa ou a peça. Cada ação fica escrita em "O que se fez", com a data.
 * Nada se apaga: tudo o que se esconde pode voltar a mostrar-se na peça ou na pessoa.
 *
 * @property PedidoRemocao $record
 */
class EditPedidoRemocao extends EditRecord
{
    protected static string $resource = PedidoRemocaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->resolverAction(),
            ActionGroup::make([
                $this->esconderMarcacoesAction(),
                $this->esconderPessoaAction(),
                $this->despublicarPecaAction(),
            ])
                ->label('Retirar do site')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('warning')
                ->button()
                ->dropdownPlacement('bottom-start')
                ->dropdownWidth(Width::ExtraSmall),
            ActionGroup::make([
                Action::make('abrirNumeros')
                    ->label('Números da fotografia')
                    ->icon(Heroicon::OutlinedHashtag)
                    ->visible(fn () => ($peca = $this->record->pecaAlvo()) && $peca->tipo->permiteMarcacoes() && $peca->temImagem())
                    ->url(fn () => PecaResource::getUrl('marcacoes', ['record' => $this->record->pecaAlvo()])),
                Action::make('abrirPeca')
                    ->label('Ficha da peça')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->visible(fn () => (bool) $this->record->pecaAlvo())
                    ->url(fn () => PecaResource::getUrl('edit', ['record' => $this->record->pecaAlvo()])),
                Action::make('abrirPessoa')
                    ->label('Ficha da pessoa')
                    ->icon(Heroicon::OutlinedUser)
                    ->visible(fn () => (bool) $this->record->pessoaAlvo())
                    ->url(fn () => PessoaResource::getUrl('edit', ['record' => $this->record->pessoaAlvo()])),
                Action::make('verNoSite')
                    ->label('Ver a peça no site')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->visible(fn () => (bool) $this->record->pecaAlvo()?->publicado)
                    ->url(fn () => route('peca', $this->record->pecaAlvo()), shouldOpenInNewTab: true),
            ])
                ->label('Abrir')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->button()
                ->dropdownPlacement('bottom-start')
                ->dropdownWidth(Width::ExtraSmall),
            DeleteAction::make(),
        ];
    }

    private function resolverAction(): Action
    {
        return Action::make('resolver')
            ->label('Dar como resolvido')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn () => ! $this->record->estaResolvido())
            ->modalHeading('Dar o pedido como resolvido')
            ->modalSubmitActionLabel('Dar como resolvido')
            ->modalDescription('Fica a data de hoje em "Quando". A nota junta-se a "O que se fez".')
            ->schema([
                Textarea::make('nota')
                    ->label('Nota (opcional)')
                    ->placeholder('Por exemplo: respondido por email; a pessoa ficou satisfeita.')
                    ->rows(3),
            ])
            ->action(function (array $data) {
                $this->recarregar();
                $this->record->resolver($data['nota'] ?? null);
                $this->depois('Pedido resolvido');
            });
    }

    private function esconderMarcacoesAction(): Action
    {
        return Action::make('esconderMarcacoes')
            ->label(fn () => $this->record->marcacoesAlvo()->count() > 1 ? 'Esconder os números' : 'Esconder o número')
            ->icon(Heroicon::OutlinedHashtag)
            ->visible(fn () => $this->record->marcacoesAlvo()->isNotEmpty())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedEyeSlash)
            ->modalHeading('Esconder na fotografia')
            ->modalSubmitActionLabel('Esconder')
            ->modalDescription(fn () => 'Deixa de aparecer no site: '
                .$this->record->marcacoesAlvo()
                    ->map(fn (Marcacao $m) => 'n.º '.$m->numero.' da '.$m->peca->ref.($m->pessoa ? ' ('.$m->pessoa->nome.')' : ''))
                    ->implode(', ')
                .'. A fotografia continua no site e o número não se apaga.')
            ->schema([$this->campoResolver()])
            ->action(function (array $data) {
                $this->recarregar();
                $this->record->esconderMarcacoes((bool) ($data['resolver'] ?? false));
                $this->depois('Número escondido');
            });
    }

    private function esconderPessoaAction(): Action
    {
        return Action::make('esconderPessoa')
            ->label('Esconder a pessoa')
            ->icon(Heroicon::OutlinedUserMinus)
            ->visible(fn () => ($pessoa = $this->record->pessoaAlvo()) && ! $pessoa->oculta)
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedEyeSlash)
            ->modalHeading('Esconder a pessoa em todo o site')
            ->modalSubmitActionLabel('Esconder')
            ->modalDescription(fn () => '«'.$this->record->pessoaAlvo()?->nome.'» deixa de aparecer no site: a página da pessoa, '
                .'o nome em todas as fotografias e a pesquisa. A ficha não se apaga.')
            ->schema([$this->campoResolver()])
            ->action(function (array $data) {
                $this->recarregar();
                $this->record->esconderPessoa((bool) ($data['resolver'] ?? false));
                $this->depois('Pessoa escondida');
            });
    }

    private function despublicarPecaAction(): Action
    {
        return Action::make('despublicarPeca')
            ->label('Retirar a peça do site')
            ->icon(Heroicon::OutlinedPhoto)
            ->color('danger')
            ->visible(fn () => (bool) $this->record->pecaAlvo()?->publicado)
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedEyeSlash)
            ->modalHeading('Retirar a peça do site')
            ->modalSubmitActionLabel('Retirar do site')
            ->modalDescription(fn () => 'A peça '.$this->record->pecaAlvo()?->ref.' deixa de aparecer no site para toda a gente. '
                .'Não se apaga: volta a aparecer se a publicar outra vez na ficha da peça.')
            ->schema([$this->campoResolver()])
            ->action(function (array $data) {
                $this->recarregar();
                $this->record->despublicarPeca((bool) ($data['resolver'] ?? false));
                $this->depois('Peça retirada do site');
            });
    }

    private function campoResolver(): Toggle
    {
        return Toggle::make('resolver')
            ->label('Dar o pedido como resolvido')
            ->default(true)
            ->visible(fn () => ! $this->record->estaResolvido());
    }

    /**
     * As ações usam o que está gravado (é isso que a confirmação descreve):
     * uma peça ou um número acabados de escolher só contam depois de "Guardar".
     */
    private function recarregar(): void
    {
        $this->record->refresh();
    }

    private function depois(string $titulo): void
    {
        $this->refreshFormData(['acao_tomada', 'data_resolucao']);
        Notification::make()->success()->title($titulo)->body('Ficou registado em "O que se fez".')->send();
    }
}
