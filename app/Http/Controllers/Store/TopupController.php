<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Topup;
use App\Services\Payments\OnlinePayments;
use App\Services\Payments\PaymentException;
use App\Services\Wallet\CreditSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Doação que vira Tropical Points: escolher o valor, pagar na InfinitePay e acompanhar. */
class TopupController extends Controller
{
    /** Pagamentos que voltaram da InfinitePay mas ainda não puderam ser conferidos. */
    public const SESSION_PENDING_CHECK = 'topups.pending_check';

    public function index(Request $request, CreditSettings $credits, OnlinePayments $payments): View
    {
        $customer = Auth::guard('customer')->user();

        return view('store.credits.index', [
            'customer' => $customer,
            'tiers' => $credits->bonusTiers(),
            'paymentsEnabled' => $payments->enabled(),
            'recent' => $customer->topups()->latest('id')->limit(5)->get(),
        ]);
    }

    public function show(Request $request, string $code): View
    {
        return view('store.credits.topup', ['topup' => $this->ownTopup($code), 'paymentsEnabled' => app(OnlinePayments::class)->enabled()]);
    }

    /** "Gerar link novamente" quando a primeira tentativa falhou. */
    public function regenerateLink(OnlinePayments $payments, string $code): RedirectResponse
    {
        $topup = $this->ownTopup($code);

        if ($topup->isPending() && ! $topup->hasPaymentLink() && ! $topup->payment_expires_at?->isPast()) {
            $payments->generate($topup)
                ? session()->flash('notice', 'Link de pagamento gerado. Clique em “Pagar agora” para concluir.')
                : session()->flash('cart_error', $topup->fresh()->payment_error ?? 'Não foi possível gerar o link de pagamento.');
        }

        return redirect()->route('topups.show', $topup->code);
    }

    /**
     * O jogador volta da InfinitePay com os dados da transação na URL. Eles não valem como prova:
     * o pagamento é conferido na API antes de qualquer crédito.
     */
    public function paymentReturn(Request $request, OnlinePayments $payments, string $code, string $token): RedirectResponse
    {
        abort_unless(OnlinePayments::validToken($code, $token), 404);

        $topup = Topup::where('code', $code)->firstOrFail();
        $nsu = $request->query('transaction_nsu');
        $slug = $request->query('slug');
        $receipt = is_string($request->query('receipt_url')) ? $request->query('receipt_url') : null;
        $target = redirect()->route('topups.show', $code);

        if ($topup->isPaid()) {
            return $target->with('notice', "{$topup->formattedCredit()} já estão na sua conta. Obrigado pela doação!");
        }

        if (! $payments->enabled() || ! OnlinePayments::validId($nsu) || ! OnlinePayments::validId($slug)
            || ($request->query('order_nsu') !== null && $request->query('order_nsu') !== $code)) {
            return $target;
        }

        try {
            $credited = $payments->confirm($topup, $nsu, $slug, $receipt);
        } catch (PaymentException) {
            // InfinitePay sem resposta agora: a página da recarga tenta de novo sozinha.
            $request->session()->put(self::SESSION_PENDING_CHECK.'.'.$code, ['nsu' => $nsu, 'slug' => $slug, 'receipt' => $receipt]);

            return $target->with('notice', 'Recebemos seu retorno. Estamos confirmando o pagamento com a InfinitePay…');
        }

        return $credited
            ? $target->with('notice', "Doação confirmada! {$topup->fresh()->formattedCredit()} foram adicionados à sua conta. Obrigado!")
            : $target;
    }

    /** Só o dono da recarga pode vê-la. */
    private function ownTopup(string $code): Topup
    {
        return Topup::where('code', $code)->where('customer_id', Auth::guard('customer')->id())->firstOrFail();
    }
}
