<?php

use Database\Seeders\TextosSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lugares: um sítio da aldeia (o Palácio da Anadia, a Escola Velha, a Igreja...) com as peças
 * que o mostram, para se ver como mudou ao longo dos anos. A ordem é escolhida no backoffice,
 * porque muitas fotografias não têm data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lugares', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->text('descricao')->nullable(); // HTML limpo
            $table->timestamps();
        });

        Schema::create('lugar_peca', function (Blueprint $table) {
            $table->foreignId('lugar_id')->constrained('lugares')->cascadeOnDelete();
            $table->foreignId('peca_id')->constrained('pecas')->cascadeOnDelete();
            $table->string('legenda')->nullable(); // ex.: "Antes das obras de 1980"
            $table->unsignedInteger('ordem')->nullable(); // vazia: ordena-se pela década
            $table->primary(['lugar_id', 'peca_id']);
        });

        if (DB::table('textos')->where('chave', 'lugares')->doesntExist()) {
            DB::table('textos')->insert([
                'chave' => 'lugares',
                'valor' => TextosSeeder::LUGARES,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lugar_peca');
        Schema::dropIfExists('lugares');
        DB::table('textos')->where('chave', 'lugares')->delete();
    }
};
