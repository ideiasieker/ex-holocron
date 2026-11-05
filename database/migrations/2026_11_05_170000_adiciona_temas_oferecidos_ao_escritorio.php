<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->json('temas_oferecidos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('escritorio_dados', function (Blueprint $table) {
            $table->dropColumn('temas_oferecidos');
        });
    }
};
