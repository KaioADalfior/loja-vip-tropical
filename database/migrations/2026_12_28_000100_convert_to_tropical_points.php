<?php

use App\Services\Settings\StoreSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A loja passa a usar Tropical Points (TPP) inteiros: 1 TPP = R$ 1 doado.
 * Os valores continuam em centavos; aqui só arredondamos o que tinha fração:
 *   - preços de produtos e planos VIP → ponto mais próximo;
 *   - compra mínima dos cupons e faixas/limites de doação → para cima (reais inteiros);
 *   - bônus de doações ainda pendentes → para cima (a favor do jogador);
 *   - saldo com fração → completa até o próximo ponto, com lançamento no extrato.
 * Não há volta (down vazio): os valores arredondados continuam válidos.
 */
return new class extends Migration
{
    public function up(): void
    {
        $round = fn (int $cents) => (int) (round($cents / 100) * 100);
        $ceil = fn (int $cents) => (int) (ceil($cents / 100) * 100);

        DB::transaction(function () use ($round, $ceil) {
            foreach (DB::table('products')->get(['id', 'price_cents', 'compare_price_cents']) as $p) {
                $price = $p->price_cents % 100 ? max(100, $round($p->price_cents)) : $p->price_cents;
                $compare = $p->compare_price_cents === null ? null : $round($p->compare_price_cents);
                if ($compare !== null && $compare <= $price) {
                    $compare = null; // o "De" deixaria de ser maior que o preço
                }
                if ($price !== $p->price_cents || $compare !== $p->compare_price_cents) {
                    DB::table('products')->where('id', $p->id)->update(['price_cents' => $price, 'compare_price_cents' => $compare]);
                }
            }

            foreach (DB::table('vip_plans')->where('price_cents', '>', 0)->get(['id', 'price_cents']) as $plan) {
                if ($plan->price_cents % 100) {
                    DB::table('vip_plans')->where('id', $plan->id)->update(['price_cents' => max(100, $round($plan->price_cents))]);
                }
            }

            foreach (DB::table('coupons')->whereNotNull('min_order_cents')->get(['id', 'min_order_cents']) as $c) {
                if ($c->min_order_cents % 100) {
                    DB::table('coupons')->where('id', $c->id)->update(['min_order_cents' => $ceil($c->min_order_cents)]);
                }
            }

            foreach (DB::table('topups')->where('status', 'pending')->get(['id', 'bonus_cents']) as $t) {
                if ($t->bonus_cents % 100) {
                    DB::table('topups')->where('id', $t->id)->update(['bonus_cents' => $ceil($t->bonus_cents)]);
                }
            }

            $this->roundDonationSettings($ceil);
            $this->roundBalances();
        });

        app(StoreSettings::class)->flush(); // configurações em cache
    }

    public function down(): void {}

    private function roundDonationSettings(callable $ceil): void
    {
        $get = fn (string $key) => DB::table('settings')->where('key', $key)->value('value');
        $put = fn (string $key, string $value) => DB::table('settings')->where('key', $key)->update(['value' => $value, 'updated_at' => now()]);

        foreach (['credits_min', 'credits_max'] as $key) {
            $value = $get($key);
            if ($value !== null && is_numeric($value) && (int) $value % 100) {
                $put($key, (string) ($key === 'credits_min' ? $ceil((int) $value) : intdiv((int) $value, 100) * 100));
            }
        }

        if (is_array($packages = json_decode((string) $get('credits_packages'), true))) {
            $fixed = array_values(array_unique(array_map(fn ($v) => $ceil((int) $v), $packages)));
            sort($fixed);
            $put('credits_packages', json_encode($fixed));
        }

        if (is_array($tiers = json_decode((string) $get('credits_bonus'), true))) {
            $put('credits_bonus', json_encode(array_values(array_map(
                fn ($t) => ['min' => $ceil((int) ($t['min'] ?? 0)), 'percent' => (int) ($t['percent'] ?? 0)],
                array_filter($tiers, 'is_array'),
            ))));
        }
    }

    /** Saldo com fração (ex.: 50,20) → completa até o próximo ponto inteiro (51 TPP), registrado no extrato. */
    private function roundBalances(): void
    {
        foreach (DB::table('customers')->get(['id', 'balance_cents']) as $customer) {
            $fraction = $customer->balance_cents % 100;
            if ($fraction === 0 || $customer->balance_cents < 0) {
                continue;
            }

            $delta = 100 - $fraction;
            $balance = $customer->balance_cents + $delta;

            DB::table('wallet_transactions')->insert([
                'customer_id' => $customer->id,
                'type' => 'adjustment',
                'amount_cents' => $delta,
                'balance_after_cents' => $balance,
                'description' => 'Conversão para Tropical Points (arredondamento)',
                'created_at' => now(),
            ]);
            DB::table('customers')->where('id', $customer->id)->update(['balance_cents' => $balance]);
        }
    }
};
