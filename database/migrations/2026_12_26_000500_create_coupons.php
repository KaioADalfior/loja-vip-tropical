<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cupons de desconto (porcentagem) para as compras com créditos.
 *
 * Os usos são contados pelos pedidos pagos que usaram o cupom: um pedido estornado ou
 * cancelado devolve o uso. O pedido guarda uma cópia do código e da porcentagem, então
 * editar ou excluir o cupom depois não muda pedidos antigos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();                         // sempre em MAIÚSCULAS
            $table->string('description', 160)->nullable();               // anotação interna
            $table->unsignedTinyInteger('percent');                       // 1 a 100
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('max_uses')->nullable();              // total (vazio = sem limite)
            $table->unsignedInteger('max_uses_per_customer')->nullable(); // por jogador (vazio = sem limite)
            $table->unsignedInteger('min_order_cents')->nullable();       // compra mínima
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('subtotal_cents')->nullable()->after('customer_phone'); // antes do desconto
            $table->unsignedInteger('discount_cents')->default(0)->after('subtotal_cents');
            $table->foreignId('coupon_id')->nullable()->after('discount_cents')->constrained()->nullOnDelete();
            $table->string('coupon_code', 30)->nullable()->after('coupon_id');
            $table->unsignedTinyInteger('coupon_percent')->nullable()->after('coupon_code');
            $table->index(['coupon_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['coupon_id', 'status']);
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['subtotal_cents', 'discount_cents', 'coupon_code', 'coupon_percent']);
        });

        Schema::dropIfExists('coupons');
    }
};
