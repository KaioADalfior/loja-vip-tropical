<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    protected function owner(array $attrs = []): Admin
    {
        return Admin::firstOrCreate(['email' => $attrs['email'] ?? 'dono@teste.com'], array_merge([
            'name' => 'Dono Teste', 'password' => 'SenhaForte123', 'role' => 'owner', 'is_active' => true,
        ], $attrs));
    }

    protected function admin(array $attrs = []): Admin
    {
        return Admin::firstOrCreate(['email' => $attrs['email'] ?? 'admin@teste.com'], array_merge([
            'name' => 'Admin Teste', 'password' => 'SenhaForte123', 'role' => 'admin', 'is_active' => true,
        ], $attrs));
    }

    protected function asOwner(): static
    {
        return $this->actingAs($this->owner(), 'admin');
    }
}
