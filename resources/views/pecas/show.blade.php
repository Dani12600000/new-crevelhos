@extends('layouts.site')

@php
    use App\Enums\TipoPeca;
    $seccao = $peca->tipo->seccao();
    $marcacoes = $peca->marcacoes;
@endphp

@section('titulo', $peca->titulo_exibicao.' ('.$peca->ref.')')
@section('descricao', \App\Support\Limpeza::semHtml($peca->descricao) ?: $peca->tipo->getLabel().' do arquivo da Memória Digital de Casais de Revelhos.')
@if ($peca->temImagem())
    @section('imagem', url($peca->urlPartilha()))
@endif

@section('conteudo')
    <div class="contentor">
        <nav class="trilho" aria-label="Está aqui">
            <a href="{{ route('inicio') }}">Início</a> ›
            <a href="{{ route('arquivo') }}">Arquivo</a> ›
            <a href="{{ route('seccao', $seccao) }}">{{ $seccao->nome() }}</a> ›
            {{ $peca->ref }}
        </nav>

        @unless ($peca->publicado)
            <p class="caixa" role="status"><strong>Pré-visualização:</strong> esta peça não está publicada e só a vê quem tem sessão no backoffice.</p>
        @endunless

        <header class="cabeca-pagina">
            <span class="ref">{{ $peca->ref }} · {{ $peca->tipo->getLabel() }}</span>
            <h1>{{ $peca->titulo_exibicao }}</h1>
        </header>

        <div class="peca">
            <div>
                <figure class="figura-peca">
                    @if ($peca->tipo === TipoPeca::Video && $peca->urlIncorporacao())
                        <iframe class="video" src="{{ $peca->urlIncorporacao() }}" title="Vídeo: {{ $peca->titulo_exibicao }}" allowfullscreen loading="lazy"></iframe>
                    @elseif ($peca->temImagem())
                        <div class="prova">
                            <div class="imagem-marcada" id="imagem-{{ $peca->ref }}" data-imagem-marcada>
                                <img src="{{ $peca->urlImagem() }}"
                                     alt="{{ $peca->tipo->getLabel() }}: {{ $peca->titulo_exibicao }}"
                                     @if ($peca->largura) width="{{ $peca->largura }}" height="{{ $peca->altura }}" @endif>
                                @foreach ($marcacoes as $m)
                                    @php
                                        // Sem pessoa: "Talvez seja X?" se o editor mostrou alguma sugestão no site.
                                        $balao = $m->pessoa?->nome
                                            ?? (($talvez = $m->nomesSugeridos()) ? "Talvez seja {$talvez}? Sabe quem é?" : 'Por identificar. Sabe quem é?');
                                    @endphp
                                    <button type="button" class="marca-numero {{ $m->pessoa ? '' : 'por-identificar' }}"
                                            style="left: {{ $m->x }}%; top: {{ $m->y }}%"
                                            data-numero="{{ $m->numero }}" aria-expanded="false"
                                            aria-label="Número {{ $m->numero }}: {{ $balao }}">
                                        {{ $m->numero }}
                                        <span class="balao" aria-hidden="true">{{ $balao }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <figcaption class="legenda-peca">
                                {{ $peca->ref }}@if ($peca->data_texto) · {{ $peca->data_texto }}@endif @if ($peca->local) · {{ $peca->local }}@endif
                            </figcaption>
                        </div>
                    @else
                        <div class="vazio"><p>Esta peça ainda não tem imagem.</p></div>
                    @endif
                </figure>

                @if ($peca->temImagem())
                    <div class="barra-imagem">
                        @if ($marcacoes->isNotEmpty())
                            <button type="button" class="botao secundario pequeno" data-alternar-numeros aria-controls="imagem-{{ $peca->ref }}" aria-pressed="false">Esconder os números</button>
                        @else
                            <span></span>
                        @endif
                        <a class="botao secundario pequeno" href="{{ $peca->urlOriginal() }}">Ver o original</a>
                    </div>
                @endif

                @if ($peca->descricao)
                    <div class="descricao texto-corrido seccao-pagina" style="margin-top:2rem">{!! $peca->descricao !!}</div>
                @endif

                @if ($peca->tipo->permiteMarcacoes() && $marcacoes->isNotEmpty())
                    <section class="seccao-pagina" aria-labelledby="titulo-quem">
                        <h2 id="titulo-quem">Quem está na fotografia</h2>
                        <x-obrigado onde="quem" />
                        <ol class="lista-pessoas">
                            @foreach ($marcacoes as $m)
                                <li data-linha-numero="{{ $m->numero }}">
                                    <span class="numero {{ $m->pessoa ? '' : 'por-identificar' }}" aria-hidden="true">{{ $m->numero }}</span>
                                    @if ($m->pessoa)
                                        <span>
                                            <a href="{{ route('pessoa', $m->pessoa) }}">{{ $m->pessoa->nome }}</a>
                                            @if ($m->pessoa->alcunha)<span class="ref">({{ $m->pessoa->alcunha }})</span>@endif
                                            <x-ligacao-identificar :peca="$peca" :marcacao="$m" class="discreto"
                                                aria-label="Não é {{ $m->pessoa->nome }}? Diga-nos quem é o número {{ $m->numero }}">Não é?</x-ligacao-identificar>
                                            @if ($talvez = $m->nomesSugeridos())
                                                <br><span class="talvez">Também há quem diga que é <strong>{{ $talvez }}</strong>.</span>
                                            @endif
                                        </span>
                                    @elseif ($talvez = $m->nomesSugeridos())
                                        <span>
                                            Por confirmar. <span class="talvez">Há quem diga que é <strong>{{ $talvez }}</strong>.</span>
                                            <x-ligacao-identificar :peca="$peca" :marcacao="$m"
                                                aria-label="Sabe quem é o número {{ $m->numero }}? Confirme ou corrija">É ou não é? Diga-nos</x-ligacao-identificar>
                                        </span>
                                    @else
                                        <span>Por identificar. <x-ligacao-identificar :peca="$peca" :marcacao="$m"
                                            aria-label="Sabe quem é o número {{ $m->numero }}?">Sabe quem é?</x-ligacao-identificar></span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>

                    {{-- Diálogo do "Sabe quem é?" (o JavaScript preenche o número, o recorte e o endereço). --}}
                    <dialog class="dialogo" aria-labelledby="dialogo-identificar-titulo" data-dialogo-identificar>
                        <form class="formulario" method="post" action="">
                            <div class="dialogo-cabeca">
                                <div class="recorte-grande" data-dialogo-recorte></div>
                                <div>
                                    <h2 id="dialogo-identificar-titulo" data-dialogo-titulo>Sabe quem é?</h2>
                                    <p data-dialogo-contesta hidden>Está identificado como <strong data-dialogo-pessoa></strong>. Se acha que é outra pessoa, diga-nos quem é.</p>
                                    <p data-dialogo-talvez hidden>Há quem diga que é <strong data-dialogo-sugeridos></strong>, mas ainda não está confirmado. Se sabe, confirme ou diga-nos quem é.</p>
                                </div>
                            </div>

                            @include('contributos._campos-identificar', ['prefixo' => 'dialogo'])

                            <div class="acoes">
                                <button type="submit" class="botao">Enviar</button>
                                <button type="button" class="botao secundario" data-fechar-dialogo>Cancelar</button>
                            </div>
                        </form>
                    </dialog>
                    @foreach ($marcacoes as $m)
                        <template data-recorte-numero="{{ $m->numero }}"><x-recorte :marcacao="$m" /><span class="numero-cara" aria-hidden="true">{{ $m->numero }}</span></template>
                    @endforeach
                @endif

                <section class="seccao-pagina" aria-labelledby="titulo-memorias">
                    <h2 id="titulo-memorias">Memórias</h2>
                    <x-obrigado onde="memorias" />
                    @if ($peca->comentarios->isEmpty())
                        <p>Ainda não há memórias sobre esta peça. Lembra-se de alguma coisa? Conte-nos aqui em baixo ou escreva na folha do café.</p>
                    @else
                        <ul class="memorias">
                            @foreach ($peca->comentarios as $c)
                                <li class="memoria">
                                    <blockquote>{!! nl2br(e($c->texto)) !!}</blockquote>
                                    <footer>
                                        {{ $c->autor ?: 'Anónimo' }} · {{ $c->origem->getLabel() }}@if ($c->data), {{ $c->data->translatedFormat('j \d\e F \d\e Y') }}@endif
                                    </footer>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($peca->publicado)
                        @php $errosMemoria = $errors->getBag('memoria'); @endphp
                        <form id="partilhar-memoria" class="formulario caixa partilhar-memoria" method="post" action="{{ route('peca.memoria', $peca) }}">
                            <h3>Partilhe uma memória</h3>
                            <p class="ajuda">Lembra-se deste dia, deste lugar ou destas pessoas? Conte-nos. A sua memória é lida por alguém da Sociedade Recreativa antes de aparecer aqui.</p>
                            @if ($errosMemoria->any())
                                <p class="erro-caixa" role="alert">Falta corrigir alguma coisa no formulário. Veja as mensagens a vermelho.</p>
                            @endif
                            @csrf
                            <x-anti-spam />
                            <x-campo nome="texto" prefixo="memoria" saco="memoria" tipo="textarea" linhas="5" max="3000" obrigatorio rotulo="A sua memória" />
                            <x-campo nome="autor" prefixo="memoria" saco="memoria" max="120" autocomplete="name" rotulo="O seu nome"
                                     ajuda="Aparece por baixo da memória. Se o deixar vazio, aparece «Anónimo»." />
                            @include('contributos._contacto', ['prefixo' => 'memoria', 'saco' => 'memoria'])
                            <div class="acoes">
                                <button type="submit" class="botao">Enviar a memória</button>
                            </div>
                        </form>
                    @endif
                </section>
            </div>

            <aside class="ficha" id="ficha" aria-label="Ficha da peça">
                <h2 class="sr-only">Ficha</h2>
                <dl>
                    <dt>Ref.</dt><dd class="mono">{{ $peca->ref }}</dd>
                    <dt>Tipo</dt><dd>{{ $peca->tipo->getLabel() }}</dd>
                    @if ($peca->jornal)<dt>Jornal</dt><dd>{{ $peca->jornal }}</dd>@endif
                    <dt>Data</dt>
                    <dd>
                        @if ($peca->data_publicacao)
                            {{ $peca->data_publicacao->translatedFormat('j \d\e F \d\e Y') }}
                        @else
                            {{ $peca->data_texto ?? 'Desconhecida' }}
                        @endif
                        @if ($peca->decada)<br><a href="{{ route('arquivo', ['decada' => $peca->decada]) }}">Anos {{ $peca->decada }}</a>@endif
                    </dd>
                    @if ($peca->local)<dt>Local</dt><dd>{{ $peca->local }}</dd>@endif
                    @if ($peca->lugares->isNotEmpty())
                        <dt>{{ $peca->lugares->count() === 1 ? 'Lugar' : 'Lugares' }}</dt>
                        <dd>
                            @foreach ($peca->lugares as $lugar)
                                <a href="{{ route('lugar', $lugar) }}">{{ $lugar->nome }}</a> <span class="ref">(ao longo do tempo)</span>@unless ($loop->last)<br>@endunless
                            @endforeach
                        </dd>
                    @endif
                    @if ($peca->temas->isNotEmpty())
                        <dt>{{ $peca->temas->count() === 1 ? 'Tema' : 'Temas' }}</dt>
                        <dd>
                            <ul class="etiquetas">
                                @foreach ($peca->temas as $tema)
                                    <li><a class="etiqueta" href="{{ route('arquivo', ['tema' => $tema->slug]) }}">{{ $tema->nome }}</a></li>
                                @endforeach
                            </ul>
                        </dd>
                    @endif
                    <dt>Autor</dt><dd>{{ $peca->autor ?? 'Desconhecido' }}</dd>
                    @if ($peca->cedido_por)<dt>Cedido por</dt><dd>{{ $peca->cedido_por }}</dd>@endif
                    @if ($peca->acervo)<dt>Acervo</dt><dd>{{ $peca->acervo->nome }}</dd>@endif
                    @if ($peca->editora)<dt>Editora</dt><dd>{{ $peca->editora }}</dd>@endif
                    @if ($peca->edicao)<dt>Edição</dt><dd>{{ $peca->edicao }}</dd>@endif
                    @if ($peca->paginas)<dt>Páginas</dt><dd>{{ $peca->paginas }}</dd>@endif
                    @if ($peca->url_original)<dt>Original</dt><dd><a href="{{ $peca->url_original }}" rel="noopener">Ver notícia na fonte</a></dd>@endif
                </dl>
                <x-obrigado onde="correcao" />
                @if ($peca->publicado)
                    <p style="margin:1.25rem 0 0;font-size:.95rem">
                        Tem uma correção ou mais informação?<br>
                        <a href="{{ route('peca.correcao', $peca) }}">Escreva-nos sobre a {{ $peca->ref }}</a>.
                    </p>
                @endif
                <p style="margin:1rem 0 0;font-size:.95rem">
                    Aparece nesta peça e quer ser retirado?<br>
                    <a href="{{ route('privacidade', ['peca' => $peca->ref]) }}#pedido">Peça aqui para o retirarmos</a>.
                </p>
            </aside>
        </div>

        <nav class="anterior-seguinte" aria-label="Outras peças de {{ $seccao->nome() }}">
            @if ($anterior)
                <a class="botao secundario" href="{{ route('peca', $anterior) }}" rel="prev">‹ {{ $anterior->ref }}</a>
            @else
                <span></span>
            @endif
            <a href="{{ route('seccao', $seccao) }}">Voltar a {{ $seccao->nome() }}</a>
            @if ($seguinte)
                <a class="botao secundario" href="{{ route('peca', $seguinte) }}" rel="next">{{ $seguinte->ref }} ›</a>
            @else
                <span></span>
            @endif
        </nav>
    </div>
@endsection
