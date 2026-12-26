<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vip_plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 80);
            $table->string('tier', 20)->default('silver'); // silver | gold | diamond
            $table->string('icon', 40)->default('crown');
            $table->string('tagline', 255)->default('');
            $table->unsignedInteger('price_cents');
            $table->unsignedSmallInteger('duration_days')->default(30);
            $table->json('benefits')->nullable();
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('external_ref', 120)->nullable();
            $table->timestamps();
        });

        // Linhas da tabela comparativa. "values" = {"<slug do plano>": true|false|"texto"}
        Schema::create('vip_comparison_rows', function (Blueprint $table) {
            $table->id();
            $table->string('label', 120);
            $table->json('values');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('vip_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->text('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vip_highlights', function (Blueprint $table) {
            $table->id();
            $table->string('icon', 40);
            $table->string('title', 80);
            $table->string('text', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vip_highlights');
        Schema::dropIfExists('vip_faqs');
        Schema::dropIfExists('vip_comparison_rows');
        Schema::dropIfExists('vip_plans');
    }
};
