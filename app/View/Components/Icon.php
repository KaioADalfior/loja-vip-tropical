<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * Ícone SVG inline a partir de resources/icons/{name}.svg.
 * Uso: <x-icon name="crown" class="..." />
 *
 * Ícones de traço: Lucide (licença ISC). Ícones Discord e Pix: Simple Icons (CC0). Selo "verified": desenho próprio.
 */
class Icon extends Component
{
    public function __construct(
        public string $name,
        public ?string $label = null,
    ) {
        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            throw new InvalidArgumentException("Nome de ícone inválido: {$name}");
        }
    }

    /**
     * Ícones temáticos que podem ser escolhidos para categorias e planos no painel,
     * com o nome exibido ao passar o mouse (agrupados por tema).
     */
    public const LABELS = [
        // Destaque e exclusivos
        'crown' => 'Coroa', 'medal' => 'Medalha', 'award' => 'Prêmio', 'trophy' => 'Troféu', 'star' => 'Estrela',
        'sparkles' => 'Brilho', 'badge-check' => 'Selo', 'flame' => 'Chama', 'rocket' => 'Foguete', 'zap' => 'Raio',
        'wand-sparkles' => 'Varinha mágica',
        // Gemas, dinheiro e cartões
        'gem' => 'Gema', 'diamond' => 'Diamante', 'coins' => 'Moedas', 'banknote' => 'Dinheiro', 'circle-dollar-sign' => 'Cifrão',
        'hand-coins' => 'Mão com moedas', 'wallet' => 'Carteira', 'piggy-bank' => 'Cofrinho', 'credit-card' => 'Cartão',
        'id-card' => 'Cartão de identidade', 'ticket' => 'Ingresso / passe', 'badge-percent' => 'Desconto', 'tag' => 'Etiqueta',
        // Combos e pacotes
        'package' => 'Pacote', 'boxes' => 'Combo de caixas', 'package-plus' => 'Pacote extra', 'gift' => 'Presente',
        'shopping-bag' => 'Sacola', 'shopping-basket' => 'Cesta', 'layers-2' => 'Camadas',
        // Veículos e aeronaves
        'car' => 'Carro', 'car-front' => 'Carro (frente)', 'truck' => 'Caminhão', 'bike' => 'Bicicleta', 'shield' => 'Blindado',
        'helicopter' => 'Helicóptero', 'plane' => 'Avião', 'plane-takeoff' => 'Avião decolando', 'ship' => 'Navio',
        'sailboat' => 'Barco', 'anchor' => 'Âncora',
        // Mansões e propriedades
        'house' => 'Casa', 'castle' => 'Mansão / castelo', 'building-2' => 'Prédio', 'hotel' => 'Hotel', 'warehouse' => 'Galpão',
        'store' => 'Loja', 'key-round' => 'Chave',
        // Extras e personalização
        'circle-plus' => 'Extra', 'puzzle' => 'Complemento', 'palette' => 'Pintura', 'shirt' => 'Roupa', 'spray-can' => 'Spray',
        'shield-check' => 'Proteção', 'timer' => 'Tempo', 'headset' => 'Suporte', 'smartphone' => 'Celular',
        'gamepad-2' => 'Jogo', 'briefcase' => 'Trabalho', 'wrench' => 'Mecânica', 'hammer' => 'Ferramenta', 'heart' => 'Coração',
        'users' => 'Grupo / organização', 'fish' => 'Pesca', 'dumbbell' => 'Academia', 'tree-palm' => 'Palmeira', 'sun' => 'Sol',
    ];

    public const CHOICES = [
        'crown', 'medal', 'award', 'trophy', 'star', 'sparkles', 'badge-check', 'flame', 'rocket', 'zap', 'wand-sparkles',
        'gem', 'diamond', 'coins', 'banknote', 'circle-dollar-sign', 'hand-coins', 'wallet', 'piggy-bank', 'credit-card',
        'id-card', 'ticket', 'badge-percent', 'tag',
        'package', 'boxes', 'package-plus', 'gift', 'shopping-bag', 'shopping-basket', 'layers-2',
        'car', 'car-front', 'truck', 'bike', 'shield', 'helicopter', 'plane', 'plane-takeoff', 'ship', 'sailboat', 'anchor',
        'house', 'castle', 'building-2', 'hotel', 'warehouse', 'store', 'key-round',
        'circle-plus', 'puzzle', 'palette', 'shirt', 'spray-can', 'shield-check', 'timer', 'headset', 'smartphone',
        'gamepad-2', 'briefcase', 'wrench', 'hammer', 'heart', 'users', 'fish', 'dumbbell', 'tree-palm', 'sun',
    ];

    public static function label(string $icon): string
    {
        return self::LABELS[$icon] ?? $icon;
    }

    /** @return list<string> Ícones temáticos que existem de fato em resources/icons. */
    public static function choices(): array
    {
        return array_values(array_intersect(self::CHOICES, self::available()));
    }

    /**
     * Nomes de ícones disponíveis (arquivos em resources/icons), para validação no painel.
     *
     * @return list<string>
     */
    public static function available(): array
    {
        return collect(glob(resource_path('icons/*.svg')) ?: [])
            ->map(fn (string $file) => basename($file, '.svg'))
            ->sort()->values()->all();
    }

    public function render(): string
    {
        $parsed = self::parse($this->name);

        $aria = $this->label
            ? 'role="img" aria-label="'.e($this->label).'"'
            : 'aria-hidden="true" focusable="false"';

        $paint = $parsed['filled']
            ? 'fill="currentColor"'
            : 'fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"';

        return '<svg {{ $attributes->merge([\'class\' => \'icon\']) }} xmlns="http://www.w3.org/2000/svg" viewBox="'
            .$parsed['viewBox'].'" '.$paint.' '.$aria.'>'.$parsed['inner'].'</svg>';
    }

    /**
     * @return array{viewBox: string, inner: string, filled: bool}
     */
    private static function parse(string $name): array
    {
        return Cache::driver('array')->rememberForever("icon.{$name}", function () use ($name) {
            $path = resource_path("icons/{$name}.svg");

            if (! is_file($path)) {
                throw new InvalidArgumentException("Ícone não encontrado: {$name}");
            }

            $svg = (string) file_get_contents($path);
            $svg = preg_replace('/<!--.*?-->/s', '', $svg);
            preg_match('/viewBox="([^"]+)"/', $svg, $vb);
            preg_match('/<svg[^>]*>(.*)<\/svg>/s', $svg, $inner);
            // Remove título e metadados (ex.: manifestos de procedência C2PA) que não devem ir para o HTML.
            $innerSvg = preg_replace('/<(title|metadata|desc)\b[^>]*>.*?<\/\1>/s', '', $inner[1] ?? '');
            $isStroke = str_contains($svg, 'stroke="currentColor"');

            return [
                'viewBox' => $vb[1] ?? '0 0 24 24',
                'inner' => trim(preg_replace('/\s+/', ' ', $innerSvg)),
                'filled' => ! $isStroke,
            ];
        });
    }
}
