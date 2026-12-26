<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\Product;
use App\Services\Cart\Cart;
use App\Services\Cart\CartLine;
use App\Support\Cpf;
use Illuminate\Support\Facades\DB;

/** Transforma o carrinho em um pedido (status inicial: "Aguardando pagamento"). */
class OrderPlacer
{
    public function __construct(private Cart $cart) {}

    /**
     * @param  array{customer_name: string, customer_cpf: string, discord_id: string, character_id: ?string, customer_email: ?string, customer_phone: ?string}  $customer
     */
    public function place(array $customer, ?string $ip, ?int $customerId = null): ?Order
    {
        $order = $this->create($customer, $ip, $customerId);

        if ($order) {
            $this->cart->clear();
        }

        return $order;
    }

    /** Cria o pedido sem esvaziar o carrinho (quem chama esvazia depois de concluir). */
    public function create(array $customer, ?string $ip, ?int $customerId = null): ?Order
    {
        $lines = $this->cart->lines();

        if ($lines === []) {
            return null;
        }

        return DB::transaction(function () use ($lines, $customer, $ip, $customerId) {
            // Categoria atual de cada produto (nome completo "Carros › Carros VIP" fica salvo no item).
            $products = Product::with('category.parent')->findMany(array_map(fn (CartLine $l) => $l->productId, $lines))->keyBy('id');

            $order = Order::create([
                'customer_id' => $customerId,
                'code' => Order::newCode(),
                'status' => Order::STATUS_PENDING,
                'customer_name' => $customer['customer_name'],
                'customer_cpf' => Cpf::digits($customer['customer_cpf']),
                'cpf_last_digits' => substr(Cpf::digits($customer['customer_cpf']), -2),
                'discord_id' => $customer['discord_id'],
                'character_id' => $customer['character_id'] ?? null,
                'customer_email' => $customer['customer_email'] ?? null,
                'customer_phone' => $customer['customer_phone'] ?? null,
                'total_cents' => array_sum(array_map(fn (CartLine $l) => $l->totalCents(), $lines)),
                'ip_address' => $ip,
                'consented_at' => now(),
            ]);

            foreach ($lines as $line) {
                $category = $products->get($line->productId)?->category;

                $order->items()->create([
                    'product_id' => $line->productId,
                    'category_id' => $category?->id,
                    'product_name' => $line->product->name,
                    'category_name' => $category?->fullName() ?? $line->product->category->fullName(),
                    'unit_price_cents' => $line->product->priceCents,
                    'quantity' => $line->quantity,
                    'total_cents' => $line->totalCents(),
                ]);
            }

            return $order;
        });
    }
}
