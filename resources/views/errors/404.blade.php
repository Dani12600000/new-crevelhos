@extends('layouts.site')

@php
    // Se o endereço era de uma peça (/peca/CRV-F-9999), mostramos a referência pedida.
    $caminho = '/'.ltrim(request()->path(), '/');
    $refPedida = preg_match('#^/peca/([A-Za-z0-9-]{1,30})$#', $caminho, $m) ? strtoupper($m[1]) : null;

    // Algumas peças ao acaso, para o visitante não ficar sem caminho.
    // Se a base de dados falhar, a página de erro tem de aparecer na mesma.
    try {
        $sugestoes = \App\Models\Peca::query()->publicadas()->inRandomOrder()->limit(4)->get();
    } catch (\Throwable) {
        $sugestoes = collect();
    }
@endphp

@section('titulo', 'Página não encontrada')
@section('descricao', 'Esta página não existe no arquivo da Memória Digital de Casais de Revelhos.')
@section('sem-menu-ativo', '1') {{-- numa página de erro nenhum item do menu fica marcado --}}

@section('conteudo')
    <div class="contentor">
        <section class="pagina-perdida" aria-labelledby="titulo-404">
            <figure class="prova-perdida" aria-hidden="true">
                <div class="prova">
                    <div class="moldura-vazia">
                        <span class="marca-numero-vazia">?</span>
                        <span class="numero-erro">404</span>
                    </div>
                    <figcaption class="legenda-peca">Prova por encontrar</figcaption>
                </div>
            </figure>

            <div class="texto-perdida">
                <span class="ref">Erro 404 · Página não encontrada</span>
                <h1 id="titulo-404">Esta peça ainda não está no arquivo</h1>

                @if ($refPedida)
                    <p class="introducao">Não encontrámos a peça <span class="mono">{{ $refPedida }}</span>. Pode ter mudado de referência ou ainda não ter sido publicada.</p>
                @else
                    <p class="introducao">Procurámos em todas as gavetas e não encontrámos esta página. Talvez o endereço tenha mudado, ou tenha uma letra trocada.</p>
                @endif

                <div class="ficha">
                    <dl>
                        <dt>Endereço</dt>
                        <dd class="mono endereco">{{ \Illuminate\Support\Str::limit($caminho, 80) }}</dd>
                        <dt>Estado</dt>
                        <dd>Por encontrar</dd>
                        <dt>Sugestão</dt>
                        <dd>Pesquise no arquivo ou volte ao início.</dd>
                    </dl>
                </div>

                <form class="pesquisa-grande pesquisa-perdida" action="{{ route('arquivo') }}" method="get" role="search">
                    <label class="sr-only" for="q-404">Pesquisar no arquivo</label>
                    <input type="search" id="q-404" name="q" placeholder="Nome, lugar, assunto…">
                    <button type="submit" class="botao">Pesquisar</button>
                </form>

                <p class="caminhos-perdida">
                    <a class="botao secundario" href="{{ route('inicio') }}">Voltar ao início</a>
                    <a class="botao secundario" href="{{ route('peca.acaso') }}">Uma peça ao acaso</a>
                </p>
            </div>
        </section>

        @if ($sugestoes->isNotEmpty())
            <section class="seccao-pagina" aria-labelledby="titulo-sugestoes">
                <h2 id="titulo-sugestoes">Enquanto está por cá…</h2>
                <ul class="grelha-pecas">
                    @foreach ($sugestoes as $peca)
                        <x-cartao-peca :peca="$peca" />
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
