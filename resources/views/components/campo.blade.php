@props([
    'nome',
    'rotulo',
    'tipo' => 'text',      // text ou textarea
    'ajuda' => null,
    'obrigatorio' => false,
    'max' => null,
    'prefixo' => 'f',      // para os ids não se repetirem quando há dois formulários na página
    'saco' => 'default',   // error bag do formulário
    'valor' => null,
    'linhas' => 4,
    'autocomplete' => 'off',
    'inputmode' => null,
])

@php
    $id = $prefixo.'-'.$nome;
    $erro = $errors->getBag($saco)->first($nome);
    $descricao = trim(($ajuda ? $id.'-ajuda ' : '').($erro ? $id.'-erro' : ''));
@endphp

<div class="campo">
    <label for="{{ $id }}">{{ $rotulo }}@unless ($obrigatorio) <span class="opcional">(opcional)</span>@endunless</label>
    @if ($ajuda)
        <p class="ajuda" id="{{ $id }}-ajuda">{{ $ajuda }}</p>
    @endif
    @if ($tipo === 'textarea')
        <textarea id="{{ $id }}" name="{{ $nome }}" rows="{{ $linhas }}"
                  @if ($max) maxlength="{{ $max }}" @endif
                  @if ($obrigatorio) required @endif
                  @if ($descricao) aria-describedby="{{ $descricao }}" @endif
                  @if ($erro) aria-invalid="true" @endif>{{ old($nome, $valor) }}</textarea>
    @else
        <input type="text" id="{{ $id }}" name="{{ $nome }}" value="{{ old($nome, $valor) }}"
               autocomplete="{{ $autocomplete }}"
               @if ($inputmode) inputmode="{{ $inputmode }}" @endif
               @if ($max) maxlength="{{ $max }}" @endif
               @if ($obrigatorio) required @endif
               @if ($descricao) aria-describedby="{{ $descricao }}" @endif
               @if ($erro) aria-invalid="true" @endif
               {{ $attributes }}>
    @endif
    @if ($erro)
        <p class="erro" id="{{ $id }}-erro">{{ $erro }}</p>
    @endif
</div>
