@extends('layouts.site')

@php
    $pessoa = $marcacao->pessoa;
@endphp

@section('titulo', 'Sabe quem é o número '.$marcacao->numero.'? ('.$peca->ref.')')
@section('descricao', 'Ajude a identificar a pessoa número '.$marcacao->numero.' da '.mb_strtolower($peca->tipo->getLabel()).' '.$peca->ref.'.')
@section('robots', 'noindex')

@section('conteudo')
    <div class="estreito">
        <nav class="trilho" aria-label="Está aqui">
            <a href="{{ route('inicio') }}">Início</a> ›
            <a href="{{ route('peca', $peca) }}">{{ $peca->ref }}</a> ›
            Número {{ $marcacao->numero }}
        </nav>

        <header class="cabeca-pagina cabeca-identificar">
            <div class="recorte-grande">
                <x-recorte :marcacao="$marcacao" />
                <span class="numero-cara" aria-hidden="true">{{ $marcacao->numero }}</span>
            </div>
            <div>
                <span class="ref">{{ $peca->ref }} · {{ $peca->titulo_exibicao }}</span>
                @if ($pessoa)
                    <h1>Não é {{ $pessoa->nome }}?</h1>
                    <p>O número {{ $marcacao->numero }} está identificado como <strong>{{ $pessoa->nome }}</strong>. Se acha que é outra pessoa, diga-nos quem é.</p>
                @elseif ($talvez = $marcacao->nomesSugeridos())
                    <h1>Sabe quem é o número {{ $marcacao->numero }}?</h1>
                    <p>Há quem diga que é <strong>{{ $talvez }}</strong>, mas ainda não está confirmado. Se sabe, confirme ou diga-nos quem é.</p>
                @else
                    <h1>Sabe quem é o número {{ $marcacao->numero }}?</h1>
                    <p>Se reconhece esta pessoa, ajude-nos a pôr-lhe um nome.</p>
                @endif
                <p><a href="{{ route('peca', $peca) }}">Ver a fotografia inteira</a></p>
            </div>
        </header>

        <form id="formulario" class="formulario caixa" method="post" action="{{ route('peca.identificar.enviar', [$peca, $marcacao->numero]) }}">
            @if ($errors->any())
                <p class="erro-caixa" role="alert">Falta corrigir alguma coisa no formulário. Veja as mensagens a vermelho.</p>
            @endif

            @include('contributos._campos-identificar', ['prefixo' => 'identificar'])

            <div class="acoes">
                <button type="submit" class="botao">Enviar</button>
                <a class="botao secundario" href="{{ route('peca', $peca) }}">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
