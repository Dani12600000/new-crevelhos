@php use App\Support\AntiSpam; @endphp
{{-- Armadilhas para robôs (ver App\Support\AntiSpam). As pessoas não veem estes campos. --}}
<div class="armadilha" aria-hidden="true">
    <label>Não preencha este campo <input type="text" name="{{ AntiSpam::CAMPO_ARMADILHA }}" value="" tabindex="-1" autocomplete="off"></label>
</div>
<input type="hidden" name="{{ AntiSpam::CAMPO_INICIO }}" value="{{ AntiSpam::marca() }}">
