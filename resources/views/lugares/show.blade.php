@extends('layouts.site')

@php
    use App\Models\Lugar;
    $n = $pecas->count();
    $capa = $comImagem->first();
    $rotulo = fn ($peca) => Lugar::quando($peca) ?? 'Sem data';
@endphp

@section('titulo', $lugar->nome.' ao longo do tempo')
@section('descricao', \App\Support\Limpeza::semHtml($lugar->descricao) ?: $lugar->nome.' em '.$n.' '.($n === 1 ? 'peça' : 'peças').' do arquivo de Casais de Revelhos: como era e como mudou.')
@if ($capa)
    @section('imagem', url($capa->urlPartilha()))
@endif

@section('conteudo')
    <div class="contentor">
        <nav class="trilho" aria-label="Está aqui">
            <a href="{{ route('inicio') }}">Início</a> › <a href="{{ route('lugares') }}">Lugares</a> › {{ $lugar->nome }}
        </nav>

        <header class="cabeca-pagina">
            <span class="ref">Lugar · {{ $n }} {{ $n === 1 ? 'peça' : 'peças' }}</span>
            <h1>{{ $lugar->nome }}</h1>
            @if ($lugar->descricao)
                <div class="introducao texto-corrido">{!! $lugar->descricao !!}</div>
            @endif
        </header>

        @if ($antes && $depois)
            <section class="comparar" id="comparar" aria-labelledby="titulo-comparar">
                <h2 id="titulo-comparar">Antes e depois</h2>
                <p class="ajuda">Arraste a barra para ver uma fotografia por cima da outra.</p>

                <div class="comparador" data-comparador style="--posicao: 50%; aspect-ratio: {{ $antes->largura && $antes->altura ? $antes->largura.' / '.$antes->altura : '4 / 3' }}">
                    <figure class="lado depois">
                        <img src="{{ $depois->urlImagem() }}" alt="{{ $lugar->nome }}, {{ $rotulo($depois) }}: {{ $depois->titulo_exibicao }}">
                        <figcaption class="etiqueta-quando">{{ $rotulo($depois) }}</figcaption>
                    </figure>
                    <figure class="lado antes">
                        <img src="{{ $antes->urlImagem() }}" alt="{{ $lugar->nome }}, {{ $rotulo($antes) }}: {{ $antes->titulo_exibicao }}">
                        <figcaption class="etiqueta-quando">{{ $rotulo($antes) }}</figcaption>
                    </figure>
                    <span class="pega" aria-hidden="true"></span>
                    <input type="range" min="0" max="100" value="50" step="1" data-comparador-barra
                           aria-label="Quanto se vê de cada fotografia: à esquerda {{ $rotulo($antes) }}, à direita {{ $rotulo($depois) }}">
                </div>

                <p class="legenda-comparar">
                    À esquerda: <a href="{{ route('peca', $antes) }}">{{ $antes->ref }}</a> ({{ $rotulo($antes) }}).
                    À direita: <a href="{{ route('peca', $depois) }}">{{ $depois->ref }}</a> ({{ $rotulo($depois) }}).
                </p>

                {{-- Escolher outras duas fotografias. Funciona sem JavaScript (recarrega a página). --}}
                <form class="escolher-comparar caixa" method="get" action="{{ route('lugar', $lugar) }}#comparar">
                    <div class="campo">
                        <label for="comparar-antes">Fotografia da esquerda</label>
                        <select id="comparar-antes" name="antes">
                            @foreach ($comImagem as $peca)
                                <option value="{{ $peca->ref }}" @selected($peca->is($antes))>{{ $rotulo($peca) }} · {{ $peca->ref }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo">
                        <label for="comparar-depois">Fotografia da direita</label>
                        <select id="comparar-depois" name="depois">
                            @foreach ($comImagem as $peca)
                                <option value="{{ $peca->ref }}" @selected($peca->is($depois))>{{ $rotulo($peca) }} · {{ $peca->ref }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="botao">Comparar</button>
                </form>
            </section>
        @endif

        <section class="seccao-pagina" aria-labelledby="titulo-percurso">
            <h2 id="titulo-percurso">Ao longo do tempo</h2>
            <ol class="linha-tempo percurso-lugar">
                @php $anteriorComImagem = null; @endphp
                @foreach ($pecas as $peca)
                    <li class="decada passo-lugar">
                        <p class="quando">{{ $rotulo($peca) }}</p>
                        @if ($peca->pivot->legenda)
                            <p class="legenda-passo">{{ $peca->pivot->legenda }}</p>
                        @endif
                        <div class="passo-conteudo">
                            <a class="prova" href="{{ route('peca', $peca) }}">
                                @if ($peca->temImagem())
                                    <img src="{{ $peca->urlImagem() }}" alt="" loading="lazy" decoding="async"
                                         @if ($peca->largura) width="{{ $peca->largura }}" height="{{ $peca->altura }}" @endif>
                                @else
                                    <span class="sem-imagem">{{ $peca->tipo->getLabel() }}</span>
                                @endif
                                <span class="legenda-peca">{{ $peca->ref }}</span>
                            </a>
                            <div>
                                <h3><a href="{{ route('peca', $peca) }}">{{ $peca->titulo_exibicao }}</a></h3>
                                <p class="meta">{{ $peca->tipo->getLabel() }}@if ($peca->autor) · {{ $peca->autor }}@endif</p>
                                @if ($peca->temImagem() && $anteriorComImagem)
                                    <a class="botao secundario pequeno" href="{{ route('lugar', ['lugar' => $lugar, 'antes' => $anteriorComImagem->ref, 'depois' => $peca->ref]) }}#comparar">Comparar com a anterior</a>
                                @endif
                            </div>
                        </div>
                    </li>
                    @if ($peca->temImagem())
                        @php $anteriorComImagem = $peca; @endphp
                    @endif
                @endforeach
            </ol>
        </section>

        <p class="caixa">
            Tem fotografias de <strong>{{ $lugar->nome }}</strong> de outros anos, ou sabe quando foram tiradas estas?
            Escreva para <a href="mailto:{{ \App\Models\Texto::valor('email_contacto', 's.r.casaisrevelhos@gmail.com') }}?subject={{ rawurlencode('Sobre o lugar '.$lugar->nome) }}">{{ \App\Models\Texto::valor('email_contacto', 's.r.casaisrevelhos@gmail.com') }}</a>.
        </p>

        <nav class="anterior-seguinte" aria-label="Outros lugares">
            <a href="{{ route('lugares') }}">Ver todos os lugares</a>
            <a href="{{ route('linha-do-tempo') }}">Linha do tempo da aldeia</a>
        </nav>
    </div>
@endsection
