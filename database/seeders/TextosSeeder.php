<?php

namespace Database\Seeders;

use App\Models\Texto;
use Illuminate\Database\Seeder;

/**
 * Cria as chaves de texto que ainda não existem, com um texto inicial.
 * Nunca substitui o que já foi escrito no backoffice.
 * Os textos das páginas antigas (início, ficha técnica, secções) vêm do importador.
 */
class TextosSeeder extends Seeder
{
    public const QUEM_E_QUEM = '<p>Estas pessoas ainda estão por identificar. Se reconhecer alguém, carregue em «Sei quem é» e diga-nos o nome. Também pode escrever na folha do café.</p>';

    public const PRIVACIDADE_SITE = '<p>O site não tem contas. Quem quiser pode sugerir nomes, partilhar memórias ou pedir uma remoção pelos formulários, mas nada aparece sem ser revisto. O site não usa cookies de publicidade nem de estatísticas. As letras do site estão alojadas no próprio servidor.</p>';

    public const LUGARES = '<p>Alguns sítios da aldeia aparecem em várias fotografias, tiradas em anos diferentes. Escolha um lugar para ver como mudou e compare uma fotografia antiga com uma mais recente.</p>';

    public function run(): void
    {
        $iniciais = [
            'email_contacto' => 's.r.casaisrevelhos@gmail.com',
            'rodape' => 'Projeto da Sociedade Recreativa Pró Casais de Revelhos, com a Câmara Municipal de Abrantes (Finaabrantes) e o Centro de Informática e Sistemas do IPT.',
            'frase_folha' => 'Reconhece alguém nesta fotografia? Escreva o número e o nome. Conte-nos também o que se lembra.',
            'quem_e_quem' => self::QUEM_E_QUEM,
            'lugares' => self::LUGARES,
            'privacidade' => implode("\n", [
                '<p>Este arquivo guarda fotografias, documentos e nomes de pessoas reais da aldeia, algumas ainda vivas. Os nomes só aparecem no site depois de confirmados no backoffice por um editor da Sociedade Recreativa.</p>',
                self::PRIVACIDADE_SITE,
                '<p>Se aparece numa fotografia, ou é familiar de alguém que aparece, pode pedir que o nome seja corrigido ou retirado, ou que a fotografia deixe de estar visível.</p>',
            ]),
        ];

        foreach (array_keys(config('crevelhos.textos')) as $chave) {
            Texto::firstOrCreate(['chave' => $chave], ['valor' => $iniciais[$chave] ?? null]);
        }
    }
}
