<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Situação do envio de cada log ao Discord (para diagnóstico no painel).
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('discord_status', 12)->nullable()->after('user_agent'); // pending | sent | failed | skipped
            $table->string('discord_error', 160)->nullable()->after('discord_status');
        });

        // Visualizações de produtos agregadas por dia (sem dados pessoais).
        Schema::create('product_view_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unique(['product_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_view_stats');
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn(['discord_status', 'discord_error']);
        });
    }
};
