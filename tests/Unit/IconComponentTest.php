<?php

namespace Tests\Unit;

use App\View\Components\Icon;
use InvalidArgumentException;
use Tests\TestCase;

class IconComponentTest extends TestCase
{
    public function test_renderiza_icone_existente(): void
    {
        $html = (string) $this->blade('<x-icon name="crown" class="x" />');

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('class="icon x"', $html);
    }

    public function test_remove_metadados_do_svg(): void
    {
        $path = resource_path('icons/zz-teste-metadata.svg');
        file_put_contents($path, '<svg viewBox="0 0 24 24" stroke="currentColor"><metadata><c2pa:manifest>AAAA</c2pa:manifest></metadata><path d="M1 1"/></svg>');

        try {
            $html = (string) $this->blade('<x-icon name="zz-teste-metadata" />');
            $this->assertStringNotContainsString('metadata', $html);
            $this->assertStringNotContainsString('c2pa', $html);
            $this->assertStringContainsString('<path d="M1 1"/>', $html);
        } finally {
            unlink($path);
        }
    }

    public function test_bloqueia_nome_com_caminho(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Icon('../../.env');
    }
}
