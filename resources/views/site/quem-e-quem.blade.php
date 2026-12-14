@extends('layouts.site')

@section('titulo', 'Quem é quem?')
@section('descricao', 'Ajude a identificar as pessoas que aparecem nas fotografias antigas de Casais de Revelhos.')

@section('conteudo')
    <div class="contentor">
        <header class="cabeca-pagina">
            <h1>Quem é quem?</h1>
            <div class="introducao texto-corrido">
                {!! \App\Models\Texto::valor('quem_e_quem', '<p>Estas pessoas ainda estão por identificar. Se reconhecer alguém, carregue em «Sei quem é» e diga-nos o nome. Também pode escrever na folha do café.</p>') !!}
            </div>
        </header>

        @if ($marcacoes->isEmpty())
            <div class="vazio">
                <p>Neste momento não há ninguém por identificar. Obrigado a todos os que ajudaram!</p>
            </div>
        @else
            <ul class="grelha-caras">
                @foreach ($marcacoes as $m)
                    <li class="cara">
                        <a href="{{ route('peca', $m->peca) }}">
                            <x-recorte :marcacao="$m" />
                            <span class="numero-cara" aria-hidden="true">{{ $m->numero }}</span>
                            <p><span class="ref">{{ $m->peca->ref }}</span><br>Número {{ $m->numero }}</p>
                        </a>
                        @if ($talvez = $m->nomesSugeridos())
                            <p class="talvez">Talvez {{ $talvez }}?</p>
                        @endif
                        <p><a href="{{ route('peca.identificar', [$m->peca, $m->numero]) }}">Sei quem é</a></p>
                    </li>
                @endforeach
            </ul>
            {{ $marcacoes->links('partials.paginacao') }}
        @endif
    </div>
@endsection
