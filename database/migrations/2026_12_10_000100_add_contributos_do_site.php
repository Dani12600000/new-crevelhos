<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contributos enviados pelo site (sugestões de nomes, memórias, pedidos de remoção).
 * Tudo entra como pendente e só aparece no site depois de revisto no backoffice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sugestoes', function (Blueprint $table) {
            $table->string('alcunha_sugerida')->nullable()->after('nome_sugerido');
            $table->text('justificacao')->nullable()->after('alcunha_sugerida'); // "como sabe?"
            $table->string('autor_nome')->nullable()->after('justificacao');     // quem sugeriu
            $table->string('contacto')->nullable()->after('autor_nome');         // nunca público
            // "Não é esta pessoa?": a pessoa que estava ligada ao número quando a sugestão chegou.
            $table->foreignId('contesta_pessoa_id')->nullable()->after('contacto')->constrained('pessoas')->nullOnDelete();
        });

        Schema::table('comentarios', function (Blueprint $table) {
            $table->string('contacto')->nullable()->after('autor'); // nunca público
        });

        Schema::table('pedidos_remocao', function (Blueprint $table) {
            $table->foreignId('peca_id')->nullable()->after('data_pedido')->constrained('pecas')->nullOnDelete();
            $table->string('origem', 20)->nullable()->after('contacto'); // folha, email, conversa, site, outra
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_remocao', function (Blueprint $table) {
            $table->dropConstrainedForeignId('peca_id');
            $table->dropColumn('origem');
        });

        Schema::table('comentarios', function (Blueprint $table) {
            $table->dropColumn('contacto');
        });

        Schema::table('sugestoes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contesta_pessoa_id');
            $table->dropColumn(['alcunha_sugerida', 'justificacao', 'autor_nome', 'contacto']);
        });
    }
};
