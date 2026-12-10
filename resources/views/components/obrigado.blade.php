@props(['onde'])

{{-- Agradecimento depois de enviar um formulário, na secção certa da página. --}}
@if (session('obrigado.onde') === $onde)
    <p class="aviso-ok" role="status" tabindex="-1" data-aviso-ok>{{ session('obrigado.mensagem') }}</p>
@endif
