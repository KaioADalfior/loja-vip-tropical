<?php

namespace Tests\Unit;

use App\View\Components\Icon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class IconChoicesTest extends TestCase
{
    public function test_todos_os_icones_do_painel_existem_tem_nome_e_renderizam(): void
    {
        $this->assertGreaterThanOrEqual(60, count(Icon::CHOICES));
        $this->assertSame(Icon::CHOICES, Icon::choices(), 'todo ícone da lista precisa ter o arquivo .svg');

        foreach (Icon::CHOICES as $icon) {
            $this->assertArrayHasKey($icon, Icon::LABELS, "sem nome em português: {$icon}");
            $html = Blade::render('<x-icon :name="$n" />', ['n' => $icon]);
            $this->assertStringContainsString('<svg', $html, $icon);
            $this->assertStringNotContainsString('<!--', $html, $icon);
        }
    }

    public function test_novos_icones_de_categoria_disponiveis(): void
    {
        foreach (['diamond', 'coins', 'banknote', 'credit-card', 'plane', 'castle', 'boxes', 'circle-plus', 'award'] as $icon) {
            $this->assertContains($icon, Icon::choices());
        }
    }
}
