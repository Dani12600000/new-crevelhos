@extends('layouts.site')

@section('titulo', 'Correção ou mais informação ('.$peca->ref.')')
@section('descricao', 'Envie uma correção ou mais informação sobre a ficha da peça '.$peca->ref.'.')
@section('robots', 'noindex')

@section('conteudo')
    <div class="estreito">
        <nav class="trilho" aria-label="Está aqui">
            <a href="{{ route('inicio') }}">Início</a> ›
            <a href="{{ route('peca', $peca) }}">{{ $peca->ref }}</a> ›
            Correção
        </nav>

        <header class="cabeca-pagina">
            <span class="ref">{{ $peca->ref }} · {{ $peca->titulo_exibicao }}</span>
            <h1>Tem uma correção ou mais informação?</h1>
            <p>A data, o local, o autor ou a descrição estão errados? Sabe mais alguma coisa sobre esta peça? Diga-nos.
               Alguém da Sociedade Recreativa lê a sua mensagem e corrige a ficha. A mensagem não aparece no site.</p>
            <p><a href="{{ route('peca', $peca) }}">Voltar à peça</a></p>
        </header>

        <form id="formulario" class="formulario caixa" method="post" action="{{ route('peca.correcao.enviar', $peca) }}">
            @if ($errors->any())
                <p class="erro-caixa" role="alert">Falta corrigir alguma coisa no formulário. Veja as mensagens a vermelho.</p>
            @endif
            @csrf
            <x-anti-spam />
            <x-campo nome="texto" prefixo="correcao" tipo="textarea" linhas="6" max="3000" obrigatorio
                     rotulo="O que está errado ou o que sabe a mais?"
                     ajuda="Por exemplo: «A fotografia é de 1958, não de 1962» ou «Foi tirada à porta da Sociedade»." />
            <x-campo nome="autor" prefixo="correcao" max="120" autocomplete="name" rotulo="O seu nome" />
            @include('contributos._contacto', ['prefixo' => 'correcao', 'para' => 'me responderem sobre esta correção'])

            <div class="acoes">
                <button type="submit" class="botao">Enviar</button>
                <a class="botao secundario" href="{{ route('peca', $peca) }}">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
