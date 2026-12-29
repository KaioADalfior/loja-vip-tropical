<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permissão por área para os usuários do painel (aba Equipe).
 *
 * Lista das áreas que o usuário acessa (ex.: ["orders","customers"]). O Dono ignora a lista e
 * acessa tudo. Vazio (null) = administradores criados antes desta etapa: continuam com o mesmo
 * acesso de antes (Admin::DEFAULT_PERMISSIONS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn('permissions');
        });
    }
};
