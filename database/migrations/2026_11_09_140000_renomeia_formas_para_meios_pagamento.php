<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tabela que guardava cartão, Pix e dinheiro são meios de pagamento. Fase 3: forma (tipo da cobrança) é outra coisa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('formas_pagamento', 'meios_pagamento');

        Schema::table('lancamentos', function (Blueprint $table) {
            $table->renameColumn('forma_pagamento_id', 'meio_pagamento_id');
        });
    }

    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->renameColumn('meio_pagamento_id', 'forma_pagamento_id');
        });

        Schema::rename('meios_pagamento', 'formas_pagamento');
    }
};
