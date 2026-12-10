{{-- Campos do "Sabe quem é?". Usados na página do número e no diálogo da página da peça. Variável: $prefixo --}}
@csrf
<x-anti-spam />

<x-campo nome="nome" :prefixo="$prefixo" rotulo="Quem é?" obrigatorio max="120"
         ajuda="O nome completo, se souber. Se não souber, o nome por que era conhecido." />
<x-campo nome="alcunha" :prefixo="$prefixo" rotulo="Alcunha" max="80" />
<x-campo nome="justificacao" :prefixo="$prefixo" tipo="textarea" linhas="3" max="2000"
         rotulo="Como sabe?"
         ajuda="Por exemplo: «é o meu avô», «andámos juntos na escola», «reconheço pela casa»." />
<x-campo nome="autor_nome" :prefixo="$prefixo" rotulo="O seu nome" max="120" autocomplete="name" />

@include('contributos._contacto', ['prefixo' => $prefixo, 'para' => 'me perguntarem sobre esta sugestão'])

<p class="nota">O que escrever não aparece logo no site: alguém da Sociedade Recreativa vai rever primeiro.</p>
