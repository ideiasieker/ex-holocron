<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('andamentos', function (Blueprint $table) {
            // Quem registrou o andamento manual. Automáticos (DJEN, DataJud) ficam sem autor.
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('andamentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('criado_por');
        });
    }
};
