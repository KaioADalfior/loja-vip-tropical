<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O Discord passa a ter apenas TRÊS webhooks, todos sobre pedidos:
 * pedido realizado, pedido cancelado e pedido pago.
 *
 * Remove os webhooks por categoria e o rastreio de envio das logs do painel
 * (as ações do painel continuam registradas em Painel → Logs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discord_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('event', 20)->unique();   // placed | canceled | paid
            $table->text('url');                     // criptografada com a APP_KEY
            $table->timestamps();
        });

        // Situação de cada envio de cada pedido (uma linha por pedido + evento).
        Schema::create('order_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('event', 20);
            $table->string('status', 12)->default('pending'); // pending | sent | failed | skipped
            $table->string('error', 255)->nullable();
            $table->string('actor', 120)->nullable();          // quem cancelou, por exemplo
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'event']);
        });

        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('discord_webhook_url'));
        Schema::table('audit_logs', fn (Blueprint $table) => $table->dropColumn(['discord_status', 'discord_error']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['discord_status', 'discord_error']));
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('discord_status', 16)->nullable();
            $table->string('discord_error', 255)->nullable();
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('discord_status', 12)->nullable();
            $table->string('discord_error', 160)->nullable();
        });
        Schema::table('categories', fn (Blueprint $table) => $table->text('discord_webhook_url')->nullable());

        Schema::dropIfExists('order_notifications');
        Schema::dropIfExists('discord_webhooks');
    }
};
