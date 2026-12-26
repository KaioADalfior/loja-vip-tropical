<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CheckoutRequest;
use App\Models\DiscordWebhook;
use App\Models\Order;
use App\Services\Cart\Cart;
use App\Services\Orders\OrderNotifier;
use App\Services\Orders\OrderPlacer;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PixPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /** Pedidos feitos nesta sessão (só quem fez o pedido consegue ver a página dele). */
    public const SESSION_ORDERS = 'orders.placed';

    public function show(Cart $cart): View|RedirectResponse
    {
        if ($cart->isEmpty()) {
            return redirect()->route('cart.show');
        }

        return view('store.checkout', ['cart' => $cart]);
    }

    public function store(CheckoutRequest $request, OrderPlacer $placer, OrderNotifier $notifier, PixPayments $pix): RedirectResponse
    {
        $order = $placer->place($request->safe()->except(['consent', 'website']), $request->ip());

        if (! $order) {
            return redirect()->route('cart.show')->with('cart_error', 'Seu carrinho está vazio ou os produtos não estão mais disponíveis.');
        }

        $request->session()->push(self::SESSION_ORDERS, $order->code);

        // Gera o Pix já na finalização. Se o Mercado Pago falhar, a página do pedido mostra
        // o motivo e o botão "Gerar Pix novamente" (o pedido não se perde).
        $pix->generate($order);

        $notifier->notify($order, DiscordWebhook::PLACED);

        return redirect()->route('orders.show', $order->code);
    }

    public function order(Request $request, PixPayments $pix, string $code): View
    {
        $order = $this->ownOrder($request, $code);

        return view('store.order', ['order' => $order->load('items'), 'paymentsEnabled' => $pix->enabled()]);
    }

    /**
     * Situação do pedido (a página consulta a cada poucos segundos para atualizar sozinha).
     * Se o webhook ainda não chegou, confere direto no Mercado Pago no máximo a cada 10 segundos.
     */
    public function status(Request $request, PixPayments $pix, string $code): JsonResponse
    {
        $order = $this->ownOrder($request, $code);

        if ($order->isPending() && $order->payment_ref && Cache::add("pix-sync:{$order->id}", true, 10)) {
            try {
                $pix->sync($order);
                $order->refresh();
            } catch (PaymentException) {
                // Sem resposta do Mercado Pago agora: mantém a situação atual.
            }
        }

        return response()->json(['status' => $order->status, 'label' => $order->statusLabel()]);
    }

    /** "Gerar Pix novamente" quando a primeira tentativa falhou. */
    public function regeneratePix(Request $request, PixPayments $pix, string $code): RedirectResponse
    {
        $order = $this->ownOrder($request, $code);

        if ($order->isPending() && ! $order->hasActivePix()) {
            $pix->generate($order)
                ? session()->flash('cart_added', 'Pix gerado. Escaneie o QR Code para pagar.')
                : session()->flash('cart_error', $order->fresh()->payment_error ?? 'Não foi possível gerar o Pix.');
        }

        return redirect()->route('orders.show', $order->code);
    }

    /** Só quem fez o pedido (mesma sessão) pode ver ou mexer nele. */
    private function ownOrder(Request $request, string $code): Order
    {
        abort_unless(in_array($code, (array) $request->session()->get(self::SESSION_ORDERS, []), true), 404);

        return Order::where('code', $code)->firstOrFail();
    }
}
