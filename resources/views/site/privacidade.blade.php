@extends('layouts.site')

@php $email = \App\Models\Texto::valor('email_contacto', 's.r.casaisrevelhos@gmail.com'); @endphp

@section('titulo', 'Privacidade')
@section('descricao', 'Como tratamos os nomes e as imagens das pessoas no arquivo, e como pedir para retirar alguém de uma fotografia.')

@section('conteudo')
    <div class="estreito">
        <header class="cabeca-pagina">
            <h1>Privacidade e pedidos de remoção</h1>
        </header>

        <div class="texto-corrido">
            {!! \App\Models\Texto::valor('privacidade', '<p>Este arquivo tem fotografias e nomes de pessoas reais, algumas ainda vivas.</p>') !!}
        </div>

        <div class="texto-corrido seccao-pagina">
            <h2>O que acontece ao que nos envia</h2>
            <p>Os nomes, as memórias e os pedidos enviados pelo site não aparecem logo: alguém da Sociedade Recreativa lê tudo primeiro e decide o que se publica.</p>
            <p>Se deixar um email ou telefone, usamo-lo só para lhe responder. Nunca aparece no site e é apagado ao fim de 6 meses (nos pedidos de remoção, 6 meses depois de o pedido estar resolvido).</p>
        </div>

        <form id="pedido" class="formulario caixa seccao-pagina" method="post" action="{{ route('pedido-remocao') }}">
            <h2>Pedir para retirar ou corrigir</h2>
            <p class="ajuda">Aparece numa fotografia, ou aparece alguém da sua família, e não quer? Diga-nos. Escondemos o nome ou a marcação sem demora e respondemos-lhe.</p>

            <x-obrigado onde="remocao" />
            @if ($errors->any() && ! $errors->has('contributo'))
                <p class="erro-caixa" role="alert">Falta corrigir alguma coisa no formulário. Veja as mensagens a vermelho.</p>
            @endif

            @csrf
            <x-anti-spam />
            <x-campo nome="requerente" prefixo="remocao" obrigatorio max="120" autocomplete="name" rotulo="O seu nome" />
            @include('contributos._contacto', ['prefixo' => 'remocao', 'obrigatorio' => true, 'para' => 'me responderem sobre este pedido'])
            <div class="campos-lado-a-lado">
                <x-campo nome="peca" prefixo="remocao" max="20" rotulo="Referência da peça" :valor="request('peca')"
                         ajuda="Está por baixo da fotografia, por exemplo CRV-F-0001." />
                <x-campo nome="numero" prefixo="remocao" max="3" inputmode="numeric" rotulo="Número da pessoa" :valor="request('numero')"
                         ajuda="O número que está em cima da pessoa." />
            </div>
            <x-campo nome="pedido" prefixo="remocao" tipo="textarea" linhas="5" max="3000" obrigatorio rotulo="O que quer que retiremos?"
                     ajuda="Por exemplo: «retirem o meu nome», «retirem a fotografia», «o nome está errado»." />

            <div class="acoes">
                <button type="submit" class="botao">Enviar o pedido</button>
            </div>
            <p class="nota">Também pode escrever para <a href="mailto:{{ $email }}?subject={{ rawurlencode('Pedido de remoção ou correção') }}">{{ $email }}</a>.</p>
        </form>
    </div>
@endsection
