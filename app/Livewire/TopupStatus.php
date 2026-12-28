<?php

namespace App\Livewire;

use App\Http\Controllers\Store\TopupController;
use App\Models\Topup;
use App\Services\Payments\OnlinePayments;
use App\Services\Payments\PaymentException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Caixa de pagamento da doação: botão "Pagar agora" (página da InfinitePay) e acompanhamento.
 * Quando o pagamento é confirmado, recarrega a página com os Tropical Points já no saldo.
 */
class TopupStatus extends Component
{
    #[Locked]
    public string $code;

    public function mount(string $code): void
    {
        $this->code = $code;
    }

    public function check(OnlinePayments $payments)
    {
        $topup = $this->topup();
        $key = TopupController::SESSION_PENDING_CHECK.'.'.$topup->code;
        $pending = session($key);

        // Voltou da InfinitePay, mas a API não respondeu: tenta conferir de novo (no máximo a cada 10 s).
        if ($topup->isPending() && is_array($pending) && Cache::add("topup-check:{$topup->id}", true, 10)) {
            try {
                $payments->confirm($topup, (string) ($pending['nsu'] ?? ''), (string) ($pending['slug'] ?? ''), $pending['receipt'] ?? null);
                session()->forget($key);
                $topup->refresh();
            } catch (PaymentException) {
                // Ainda sem resposta: tenta na próxima consulta.
            }
        }

        if (! $topup->isPending()) {
            session()->forget($key);

            return $this->redirectRoute('topups.show', $topup->code);
        }

        return null;
    }

    /** Só o dono da recarga pode acompanhá-la. */
    private function topup(): Topup
    {
        return Topup::where('code', $this->code)->where('customer_id', Auth::guard('customer')->id() ?? 0)->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.topup-status', ['topup' => $this->topup()]);
    }
}
