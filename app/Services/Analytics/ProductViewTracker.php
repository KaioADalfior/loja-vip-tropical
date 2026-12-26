<?php

namespace App\Services\Analytics;

use App\Models\Product;
use App\Support\AfterResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Conta visualizações de produtos por dia (sem guardar dados pessoais).
 * - uma visualização por produto, por visitante (sessão), por dia;
 * - ignora robôs de busca;
 * - grava DEPOIS da resposta, sem atrasar a página.
 */
class ProductViewTracker
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|discordbot|whatsapp|curl|wget|python|headless/i';

    public function __construct(private Request $request) {}

    public function track(string $productSlug): void
    {
        if (preg_match(self::BOT_PATTERN, (string) $this->request->userAgent())) {
            return;
        }

        $today = now()->toDateString();
        $sessionKey = "viewed.{$today}.{$productSlug}";

        if ($this->request->hasSession()) {
            if ($this->request->session()->has($sessionKey)) {
                return;
            }
            $this->request->session()->put($sessionKey, true);
        }

        AfterResponse::run(function () use ($productSlug, $today) {
            try {
                $productId = Product::where('slug', $productSlug)->value('id');

                if ($productId) {
                    DB::table('product_view_stats')->upsert(
                        [['product_id' => $productId, 'date' => $today, 'views' => 1]],
                        ['product_id', 'date'],
                        ['views' => DB::raw('views + 1')],
                    );
                }
            } catch (Throwable) {
                // estatística nunca pode quebrar a loja
            }
        });
    }
}
