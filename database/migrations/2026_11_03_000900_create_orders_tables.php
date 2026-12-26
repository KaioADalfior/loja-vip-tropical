<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();                 // ex.: DTR-7K3QX9
            $table->string('status', 24)->default('pending_payment')->index();

            // Dados do jogador. CPF, e-mail e telefone ficam CRIPTOGRAFADOS (LGPD).
            $table->string('customer_name', 120);
            $table->text('customer_cpf');
            $table->string('cpf_last_digits', 2);                  // apenas para identificação visual
            $table->string('discord_id', 20)->index();
            $table->string('character_id', 20)->nullable();
            $table->text('customer_email')->nullable();
            $table->text('customer_phone')->nullable();

            $table->unsignedInteger('total_cents');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('consented_at');

            // Pagamento (preenchido pela integração futura).
            $table->string('payment_provider', 40)->nullable();
            $table->string('payment_ref', 120)->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('canceled_at')->nullable();

            // Envio da log de compra ao Discord.
            $table->string('discord_status', 16)->nullable();
            $table->string('discord_error', 255)->nullable();

            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Cópia do produto no momento da compra: o pedido não muda se o produto for editado/excluído.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name', 120);
            $table->string('category_name', 160);
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('total_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
