@extends('layouts.site')

@section('titulo', 'Lugares')
@section('descricao', 'Os sítios de Casais de Revelhos ao longo dos anos: fotografias antigas e recentes do mesmo lugar, lado a lado.')

@section('conteudo')
    <div class="contentor">
        <header class="cabeca-pagina">
            <h1>Lugares</h1>
            <div class="introducao texto-corrido">
                {!! \App\Models\Texto::valor('lugares', \Database\Seeders\TextosSeeder::LUGARES) !!}
            </div>
        </header>

        @if ($lugares->isEmpty())
            @php $email = \App\Models\Texto::valor('email_contacto', 's.r.casaisrevelhos@gmail.com'); @endphp
            <div class="vazio">
                <p class="introducao">Ainda não há lugares para mostrar.</p>
                <p>Tem fotografias do mesmo sítio da aldeia tiradas em anos diferentes? Escreva para <a href="mailto:{{ $email }}">{{ $email }}</a>.</p>
            </div>
        @else
            <ul class="grelha-lugares">
                @foreach ($lugares as $l)
                    <li class="cartao-lugar">
                        <div class="prova">
                            <div class="par-lugar {{ $l->depois ? '' : 'so-uma' }}">
                                @foreach (array_filter([$l->antes, $l->depois]) as $peca)
                                    <div class="imagem"><img src="{{ $peca->urlMiniatura() }}" alt="" loading="lazy" decoding="async"></div>
                                @endforeach
                                @unless ($l->antes)
                                    <div class="imagem"><span class="sem-imagem">{{ $l->lugar->nome }}</span></div>
                                @endunless
                            </div>
                            <div class="ficha-curta">
                                <h2 class="titulo">{{ $l->lugar->nome }}</h2>
                                <p class="meta">
                                    {{ $l->total }} {{ $l->total === 1 ? 'peça' : 'peças' }}@if ($l->de) · @if ($l->de === $l->ate) anos {{ $l->de }} @else dos anos {{ $l->de }} aos anos {{ $l->ate }} @endif @endif
                                </p>
                            </div>
                        </div>
                        <a class="ligacao" href="{{ route('lugar', $l->lugar) }}"><span class="sr-only">Ver {{ $l->lugar->nome }} ao longo do tempo</span></a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
