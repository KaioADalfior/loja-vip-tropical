<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preço "De" (riscado) para exibir o desconto: "De R$ 149,99 por R$ 103,99 (-31%)".
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('compare_price_cents')->nullable()->after('price_cents');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('compare_price_cents');
        });
    }
};
