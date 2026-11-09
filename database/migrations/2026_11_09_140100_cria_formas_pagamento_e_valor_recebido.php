<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formas de pagamento (tipo da cobrança: inicial, parcelamento, êxito, à vista, pro bono), meios novos,
 * forma e meio em cada lançamento, e o valor efetivamente recebido (já descontadas as taxas).
 */
return new class extends Migration
{
    private const FORMAS = [
        ['Inicial', 'inicial'],
        ['Inicial + parcelamento', 'inicial_parcelamento'],
        ['Inicial + % de êxito', 'inicial_exito'],
        ['Sem inicial + % de êxito', 'sem_inicial_exito'],
        ['Pagamento à vista', 'avista'],
        ['Sem cobrança de honorários (pro bono)', 'probono'],
    ];

    private const MEIOS_NOVOS = ['Transferência bancária', 'Retenção em conta', 'Boleto bancário'];

    public function up(): void
    {
        Schema::create('formas_pagamento', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('nome_busca', 120);
            // Nome próprio: o índice da tabela antiga (renomeada para meios_pagamento) ainda leva o nome formas_pagamento_...
            $table->unique('nome_busca', 'formas_pagamento_busca_unique');
            $table->string('tipo', 30);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->camposExclusao();
        });

        foreach (self::FORMAS as [$nome, $tipo]) {
            DB::table('formas_pagamento')->insert([
                'nome' => $nome, 'nome_busca' => mb_strtolower($nome), 'tipo' => $tipo, 'ativo' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (self::MEIOS_NOVOS as $nome) {
            if (! DB::table('meios_pagamento')->where('nome_busca', mb_strtolower($nome))->exists()) {
                DB::table('meios_pagamento')->insert([
                    'nome' => $nome, 'nome_busca' => mb_strtolower($nome), 'ativo' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        Schema::table('lancamentos', function (Blueprint $table) {
            $table->foreignId('forma_pagamento_id')->nullable()->after('meio_pagamento_id')->constrained('formas_pagamento')->nullOnDelete();
            $table->decimal('valor_recebido', 14, 2)->nullable()->after('valor');
        });
    }

    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('forma_pagamento_id');
            $table->dropColumn('valor_recebido');
        });

        Schema::dropIfExists('formas_pagamento');
    }
};
