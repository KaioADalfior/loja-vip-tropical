<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Popula o banco com as configurações da loja e o conteúdo DEMONSTRATIVO.
     * O administrador é criado separadamente: php artisan admin:create
     */
    public function run(): void
    {
        $this->call([
            StoreSettingsSeeder::class,
            DemoCatalogSeeder::class,
            DemoVipSeeder::class,
        ]);
    }
}
