<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Correções e informação a mais sobre a ficha de uma peça ("Tem uma correção?").
 * Ao contrário das memórias, nunca aparecem no site: servem para quem cataloga corrigir a ficha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correcoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peca_id')->constrained('pecas')->cascadeOnDelete();
            $table->text('texto');
            $table->string('autor')->nullable();
            $table->string('contacto')->nullable(); // nunca público; apagado ao fim de 6 meses
            $table->string('origem', 20)->nullable();
            $table->date('data')->nullable();
            $table->text('notas')->nullable(); // o que se fez (interno)
            $table->date('tratada_em')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correcoes');
    }
};
