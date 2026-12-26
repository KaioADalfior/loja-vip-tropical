<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dados da cobrança Pix (Mercado Pago) de cada pedido. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('pix_qr_code')->nullable()->after('payment_ref');       // "copia e cola"
            $table->mediumText('pix_qr_image')->nullable()->after('pix_qr_code'); // PNG em base64
            $table->string('pix_ticket_url', 500)->nullable()->after('pix_qr_image');
            $table->timestamp('pix_expires_at')->nullable()->after('pix_ticket_url')->index();
            $table->string('payment_error', 255)->nullable()->after('pix_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['pix_expires_at']);
            $table->dropColumn(['pix_qr_code', 'pix_qr_image', 'pix_ticket_url', 'pix_expires_at', 'payment_error']);
        });
    }
};
