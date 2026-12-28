<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Topup;
use App\Services\Payments\OnlinePayments;
use App\Services\Payments\PaymentException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Doações (InfinitePay), que viram Tropical Points. O painel só consulta: nunca credita por conta própria. */
class TopupController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Topup::STATUSES) ? $request->query('status') : null;
        $search = trim((string) $request->query('busca', ''));
        $term = str_replace(['%', '_'], '', $search);

        $topups = Topup::with('customer')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '' && $term === '', fn ($q) => $q->whereRaw('1 = 0'))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', '%'.mb_strtoupper($term).'%')
                ->orWhereHas('customer', fn ($c) => $c->where('discord_id', 'like', "%{$term}%")->orWhere('discord_username', 'like', "%{$term}%"))))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.topups.index', [
            'topups' => $topups,
            'filters' => compact('status', 'search'),
            'counts' => Topup::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'paidTotal' => (int) Topup::where('status', Topup::STATUS_PAID)->sum('amount_cents'),
        ]);
    }

    public function show(Topup $topup): View
    {
        return view('admin.topups.show', ['topup' => $topup->load('customer')]);
    }

    /** Confere na InfinitePay um pagamento avisado que não pôde ser conferido na hora. */
    public function check(Topup $topup, OnlinePayments $payments): RedirectResponse
    {
        if (! $topup->payment_nsu || ! $topup->payment_ref) {
            return back()->with('error', 'A InfinitePay ainda não avisou nenhum pagamento desta doação.');
        }

        try {
            $credited = $payments->confirm($topup, $topup->payment_nsu, $topup->payment_ref);
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $credited
            ? 'Pagamento confirmado pela InfinitePay: Tropical Points adicionados ao jogador.'
            : 'Conferido na InfinitePay: nenhum pagamento novo.');
    }
}
