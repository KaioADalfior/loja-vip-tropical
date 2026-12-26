<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;

/**
 * Desenvolvimento: ao fechar o "composer dev" / "npm run dev" (principalmente no Windows), o
 * arquivo public/hot pode ficar para trás. Com ele, o Laravel busca o CSS e o JavaScript no
 * servidor do Vite, que já não está rodando, e a loja abre sem estilo nenhum.
 *
 * Se o servidor do Vite não responde, o arquivo é ignorado e a loja usa os arquivos do
 * "npm run build". Quando o "composer dev" é aberto de novo, o arquivo é recriado e volta a valer.
 */
final class ViteHotFile
{
    /** Guarda qual public/hot já foi conferido e estava parado, para não testar a cada página. */
    private const MARKER = 'framework/cache/vite-hot-parado';

    public static function ignoreIfServerIsDown(?string $hotFile = null, float $timeout = 0.25): bool
    {
        $hotFile ??= Vite::hotFile();

        if (! is_file($hotFile)) {
            return false;
        }

        $url = trim((string) @file_get_contents($hotFile));
        $stamp = @filemtime($hotFile).'|'.$url;
        $marker = storage_path(self::MARKER);

        if (@file_get_contents($marker) !== $stamp) {
            if (self::isReachable($url, $timeout)) {
                return false;
            }

            @file_put_contents($marker, $stamp);
        }

        // Caminho que não existe: para o Laravel, o servidor do Vite não está rodando.
        Vite::useHotFile(storage_path('framework/vite-hot-ignorado'));

        return true;
    }

    private static function isReachable(string $url, float $timeout): bool
    {
        $parts = parse_url($url);
        $host = trim((string) ($parts['host'] ?? ''), '[]');

        if ($host === '') {
            return false;
        }

        $port = (int) ($parts['port'] ?? (($parts['scheme'] ?? 'http') === 'https' ? 443 : 80));
        $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);

        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }
}
