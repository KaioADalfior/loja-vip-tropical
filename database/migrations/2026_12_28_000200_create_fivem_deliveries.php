<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entrega automática no servidor FiveM.
 * - products.delivery_code: o que o servidor entrega (veja App\Support\DeliveryCode).
 * - deliveries: uma linha por item de pedido pago com código de entrega. O servidor busca as
 *   pendentes pela API (/api/fivem/entregas) e devolve o resultado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('delivery_code', 500)->nullable()->after('external_ref');
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('discord_id', 20)->index();
            $table->string('character_id', 20)->nullable();
            $table->string('product_name', 120);
            $table->string('code', 500);                       // cópia do código no momento da compra
            $table->unsignedSmallInteger('quantity');
            $table->string('status', 16)->default('pending')->index(); // pending | processing | delivered | failed | canceled
            $table->unsignedInteger('attempts')->default(0);
            $table->string('last_error', 255)->nullable();
            $table->string('server_note', 255)->nullable();    // ex.: "Entregue com o jogador offline"
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('delivery_code');
        });
    }
};
