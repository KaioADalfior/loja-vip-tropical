<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\Topup;
use App\Models\WalletTransaction;
use App\Services\Wallet\CreditSettings;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Conversão para Tropical Points inteiros: valores antigos com centavos são arredondados sem perder nada. */
class TropicalPointsMigrationTest extends TestCase
{
    private function runConversion(): void
    {
        (require database_path('migrations/2026_12_28_000100_convert_to_tropical_points.php'))->up();
    }

    public function test_arredonda_precos_limites_bonus_pendentes_e_saldos(): void
    {
        $product = Product::where('slug', 'vortex-gt-r')->first();
        DB::table('products')->where('id', $product->id)->update(['price_cents' => 8990, 'compare_price_cents' => 9040]);
        DB::table('vip_plans')->update(['price_cents' => 1990]);
        $coupon = Coupon::create(['code' => 'ANTIGO', 'percent' => 10, 'min_order_cents' => 4990]);
        app(CreditSettings::class)->save([1050, 2500], 550, 50090, [['min' => 4990, 'percent' => 10]]);

        $customer = $this->makeCustomer(balance: 5020); // 50,20
        $topup = Topup::create(['code' => 'REC-ANTIGO', 'customer_id' => $customer->id, 'amount_cents' => 2500, 'bonus_cents' => 125, 'status' => 'pending']);

        $this->runConversion();

        $product->refresh();
        $this->assertSame(9000, $product->price_cents);
        $this->assertNull($product->compare_price_cents); // 90,40 → 90: deixaria de ser maior que o preço
        $this->assertSame([2000], DB::table('vip_plans')->distinct()->pluck('price_cents')->all());
        $this->assertSame(5000, $coupon->fresh()->min_order_cents);
        $this->assertSame(200, $topup->fresh()->bonus_cents);

        $credits = app(CreditSettings::class);
        $this->assertSame(600, $credits->min());
        $this->assertSame(50000, $credits->max());
        $this->assertSame([1100, 2500], $credits->packages());
        $this->assertSame([['min' => 5000, 'percent' => 10]], $credits->bonusTiers());

        // Saldo 50,20 → 51 TPP, com lançamento no extrato (saldo continua igual à soma do extrato).
        $this->assertSame(5100, $customer->fresh()->balance_cents);
        $entry = WalletTransaction::where('customer_id', $customer->id)->latest('id')->first();
        $this->assertSame(80, $entry->amount_cents);
        $this->assertSame('Conversão para Tropical Points (arredondamento)', $entry->description);
        $this->assertSame(5100, (int) WalletTransaction::where('customer_id', $customer->id)->sum('amount_cents'));

        // Rodar de novo não muda nada.
        $this->runConversion();
        $this->assertSame(5100, $customer->fresh()->balance_cents);
        $this->assertSame(2, WalletTransaction::where('customer_id', $customer->id)->count());
    }
}
