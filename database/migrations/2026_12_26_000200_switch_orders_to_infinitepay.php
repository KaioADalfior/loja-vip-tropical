<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Troca o Pix do Mercado Pago (QR Code dentro da loja) pelo link de pagamento da InfinitePay
 * (Pix ou cartão na página da InfinitePay).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['pix_expires_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['pix_qr_code', 'pix_qr_image', 'pix_ticket_url', 'pix_expires_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_url', 500)->nullable()->after('payment_ref');          // link de pagamento
            $table->timestamp('payment_expires_at')->nullable()->after('payment_url')->index();
            $table->string('payment_nsu', 120)->nullable()->after('payment_expires_at');   // transação na InfinitePay
            $table->string('payment_method', 20)->nullable()->after('payment_nsu');        // pix | credit_card
            $table->string('payment_receipt_url', 500)->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_expires_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_url', 'payment_expires_at', 'payment_nsu', 'payment_method', 'payment_receipt_url']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->text('pix_qr_code')->nullable()->after('payment_ref');
            $table->mediumText('pix_qr_image')->nullable()->after('pix_qr_code');
            $table->string('pix_ticket_url', 500)->nullable()->after('pix_qr_image');
            $table->timestamp('pix_expires_at')->nullable()->after('pix_ticket_url')->index();
        });
    }
};
