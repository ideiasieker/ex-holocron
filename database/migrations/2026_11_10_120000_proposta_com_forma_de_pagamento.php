<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Proposta com forma de pagamento (lista de formas) e percentual de êxito quando a forma tem êxito.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atendimento_propostas', function (Blueprint $table) {
            $table->foreignId('forma_pagamento_id')->nullable()->after('forma_pagamento')->constrained('formas_pagamento')->nullOnDelete();
            $table->decimal('percentual_exito', 5, 2)->nullable()->after('forma_pagamento_id');
        });
    }

    public function down(): void
    {
        Schema::table('atendimento_propostas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('forma_pagamento_id');
            $table->dropColumn('percentual_exito');
        });
    }
};
