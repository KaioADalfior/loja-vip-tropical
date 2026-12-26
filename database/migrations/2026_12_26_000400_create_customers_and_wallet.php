<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contas de jogador (login com Discord), carteira de créditos e recargas.
 *
 * - customers.balance_cents é o saldo atual; ele só muda junto com um lançamento em
 *   wallet_transactions, dentro da mesma transação do banco e com a linha do jogador travada.
 * - wallet_transactions é o extrato: lançamentos nunca são editados nem apagados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('discord_id', 20)->unique();
            $table->string('discord_username', 64);
            $table->string('discord_name', 100)->nullable();     // nome de exibição no Discord
            $table->string('discord_avatar', 100)->nullable();   // hash do avatar
            $table->string('name', 120)->nullable();             // nome completo (dados da compra)
            $table->text('cpf')->nullable();                     // criptografado
            $table->string('cpf_last_digits', 2)->nullable();
            $table->text('email')->nullable();                   // criptografado
            $table->text('phone')->nullable();                   // criptografado
            $table->string('character_id', 20)->nullable();
            $table->bigInteger('balance_cents')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->string('blocked_reason', 255)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('topups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();                       // REC-XXXXXX
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount_cents');                    // valor pago
            $table->unsignedInteger('bonus_cents')->default(0);         // bônus definido na criação
            $table->string('status', 16)->default('pending')->index();  // pending | paid | canceled
            $table->string('payment_provider', 40)->nullable();
            $table->string('payment_url', 500)->nullable();
            $table->timestamp('payment_expires_at')->nullable()->index();
            $table->string('payment_nsu', 120)->nullable();
            $table->string('payment_ref', 120)->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->string('payment_receipt_url', 500)->nullable();
            $table->string('payment_error', 255)->nullable();
            $table->string('discord_status', 16)->nullable();
            $table->string('discord_error', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->index();             // topup | bonus | purchase | refund | adjustment
            $table->bigInteger('amount_cents');               // positivo = entrada; negativo = saída
            $table->bigInteger('balance_after_cents');
            $table->string('description', 255);
            $table->foreignId('topup_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['customer_id', 'id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });

        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('topups');
        Schema::dropIfExists('customers');
    }
};
