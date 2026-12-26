<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('name', 120);
            $table->string('summary', 255);
            $table->text('description');
            $table->unsignedInteger('price_cents');
            $table->string('image', 255)->nullable();
            $table->string('badge', 40)->nullable();
            $table->json('benefits')->nullable();
            $table->json('details')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            // Texto normalizado (minúsculas, sem acento) para busca igual em SQLite e MySQL.
            $table->text('search_index')->nullable();
            // Reservado para integrações futuras (ex.: ID do pacote na Tebex). Não usado nesta versão.
            $table->string('external_ref', 120)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'is_featured']);
            $table->index(['category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
