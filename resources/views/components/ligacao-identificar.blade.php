@props(['peca', 'marcacao'])

{{-- "Sabe quem é?" / "Não é?". Sem JavaScript abre a página do número; com JavaScript abre o diálogo. --}}
<a href="{{ route('peca.identificar', [$peca, $marcacao->numero]) }}"
   data-identificar="{{ $marcacao->numero }}"
   data-acao="{{ route('peca.identificar.enviar', [$peca, $marcacao->numero]) }}"
   @if ($marcacao->pessoa) data-pessoa="{{ $marcacao->pessoa->nome }}" @endif
   @if (! $marcacao->pessoa && ($sugeridos = $marcacao->nomesSugeridos())) data-sugeridos="{{ $sugeridos }}" @endif
   {{ $attributes }}>{{ $slot }}</a>
