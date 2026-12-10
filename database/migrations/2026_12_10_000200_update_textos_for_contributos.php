<?php

use Database\Seeders\TextosSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Os textos iniciais de "Quem é quem?" e da privacidade diziam que o site não
 * tinha formulários. Troca só o que ainda está igual ao texto inicial: o que
 * já foi reescrito no backoffice fica como está.
 */
return new class extends Migration
{
    private const ANTIGOS = [
        'quem_e_quem' => [
            '<p>Estas pessoas ainda estão por identificar. Se reconhecer alguém, diga-nos o número e a referência da fotografia: na folha do café ou por email.</p>',
            TextosSeeder::QUEM_E_QUEM,
        ],
        'privacidade' => [
            '<p>O site não tem contas, formulários nem comentários públicos, e não usa cookies de publicidade nem de estatísticas. As letras do site estão alojadas no próprio servidor.</p>',
            TextosSeeder::PRIVACIDADE_SITE,
        ],
    ];

    public function up(): void
    {
        $this->trocar(antigo: 0, novo: 1);
    }

    public function down(): void
    {
        $this->trocar(antigo: 1, novo: 0);
    }

    private function trocar(int $antigo, int $novo): void
    {
        foreach (self::ANTIGOS as $chave => $versoes) {
            $valor = DB::table('textos')->where('chave', $chave)->value('valor');

            if (is_string($valor) && str_contains($valor, $versoes[$antigo])) {
                DB::table('textos')->where('chave', $chave)
                    ->update(['valor' => str_replace($versoes[$antigo], $versoes[$novo], $valor), 'updated_at' => now()]);
            }
        }
    }
};
