<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->json('datas_pagamento')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->dropColumn('datas_pagamento');
        });
    }
};
