{{-- Contacto (nunca aparece no site) e autorização para o guardar. Variáveis: $prefixo, $saco, $obrigatorio, $para --}}
@php
    $obrigatorio ??= false;
    $saco ??= 'default';
    $erroAutorizo = $errors->getBag($saco)->first('autorizo');
@endphp

<x-campo nome="contacto" :prefixo="$prefixo" :saco="$saco" :obrigatorio="$obrigatorio" max="190" autocomplete="email"
         rotulo="Email ou telefone"
         :ajuda="$obrigatorio ? 'Só para lhe respondermos. Nunca aparece no site.' : 'Se quiser que lhe respondamos. Nunca aparece no site.'"
         data-contacto />

<div class="campo caixa-verificacao" data-autorizo>
    <input type="checkbox" id="{{ $prefixo }}-autorizo" name="autorizo" value="1" @checked(old('autorizo'))
           @if ($erroAutorizo) aria-invalid="true" aria-describedby="{{ $prefixo }}-autorizo-erro" @endif>
    <label for="{{ $prefixo }}-autorizo">
        Autorizo que guardem o meu contacto só para {{ $para ?? 'me responderem' }}.
        {{ $obrigatorio ? 'É apagado 6 meses depois de o pedido estar resolvido.' : 'É apagado ao fim de 6 meses.' }}
    </label>
    @if ($erroAutorizo)
        <p class="erro" id="{{ $prefixo }}-autorizo-erro">{{ $erroAutorizo }}</p>
    @endif
</div>
