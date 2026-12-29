<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\WalletTransaction;
use App\Services\Audit\AuditLogger;
use App\Services\Wallet\InsufficientBalance;
use App\Services\Wallet\Wallet;
use App\Support\Points;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Jogadores (contas do Discord): Tropical Points, extrato, pedidos, doações, ajuste de saldo e bloqueio. */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('busca', ''));
        $term = str_replace(['%', '_'], '', $search);
        $blocked = $request->query('situacao') === 'bloqueados';

        $customers = Customer::query()
            ->withCount(['orders', 'topups' => fn ($q) => $q->where('status', 'paid')])
            ->when($blocked, fn ($q) => $q->where('is_blocked', true))
            ->when($search !== '' && $term === '', fn ($q) => $q->whereRaw('1 = 0'))
            // Busca por ID ou nome do Discord e nome completo (CPF e e-mail são criptografados).
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('discord_id', 'like', "%{$term}%")
                ->orWhere('discord_username', 'like', "%{$term}%")
                ->orWhere('discord_name', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%")))
            ->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'filters' => ['search' => $search, 'blocked' => $blocked],
            'totals' => ['count' => Customer::count(), 'balance' => (int) Customer::sum('balance_cents')],
        ]);
    }

    public function show(Customer $customer): View
    {
        return view('admin.customers.show', [
            'customer' => $customer,
            'transactions' => $customer->transactions()->with('admin', 'order', 'topup')->latest('id')->paginate(15, pageName: 'extrato')->withQueryString(),
            'orders' => $customer->orders()->latest('id')->limit(10)->get(),
            'topups' => $customer->topups()->latest('id')->limit(10)->get(),
        ]);
    }

    /** Ajuste manual de saldo (somente Dono, com motivo; fica no extrato e nos Logs). */
    public function adjust(Request $request, Customer $customer, Wallet $wallet, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('area.customers.balance');

        $data = $request->validate([
            'direction' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'string', 'max:12'],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ], [], ['amount' => 'valor', 'reason' => 'motivo', 'direction' => 'tipo']);

        $cents = Points::parseDecimal($data['amount']);

        if ($cents === null || $cents <= 0 || $cents > 500000) {
            return back()->withErrors(['amount' => 'Informe um valor entre 0,01 e 5.000 TPP (ex.: 15 ou 15,50).'])->withInput();
        }

        $admin = $request->user('admin');
        $reason = 'Ajuste: '.trim($data['reason']);

        try {
            $data['direction'] === 'credit'
                ? $wallet->credit($customer, $cents, WalletTransaction::ADJUSTMENT, $reason, admin: $admin)
                : $wallet->debit($customer, $cents, WalletTransaction::ADJUSTMENT, $reason, admin: $admin);
        } catch (InsufficientBalance) {
            return back()->withErrors(['amount' => 'O jogador não tem saldo suficiente para esse débito.'])->withInput();
        }

        $audit->record('customer.balance_adjusted', ($data['direction'] === 'credit' ? 'Crédito' : 'Débito')." manual de ".Points::format($cents)." para {$customer->displayName()}", $customer, [
            'jogador' => $customer->displayName(), 'discord' => $customer->discord_id,
            'valor' => ($data['direction'] === 'credit' ? '+ ' : '− ').Points::format($cents),
            'motivo' => trim($data['reason']), 'saldo atual' => $customer->formattedBalance(),
        ]);

        return back()->with('success', 'Saldo ajustado. Novo saldo: '.$customer->formattedBalance().'.');
    }

    public function block(Request $request, Customer $customer, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('area.customers.block');

        $reason = trim((string) $request->validate(['block_reason' => ['required', 'string', 'min:5', 'max:200']], [], ['block_reason' => 'motivo'])['block_reason']);
        $customer->forceFill(['is_blocked' => true, 'blocked_reason' => $reason, 'remember_token' => null])->save();
        $audit->record('customer.blocked', "Jogador {$customer->displayName()} bloqueado", $customer, ['discord' => $customer->discord_id, 'motivo' => $reason]);

        return back()->with('success', "{$customer->displayName()} foi bloqueado: não consegue mais entrar nem comprar.");
    }

    public function unblock(Customer $customer, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('area.customers.block');

        $customer->forceFill(['is_blocked' => false, 'blocked_reason' => null])->save();
        $audit->record('customer.unblocked', "Jogador {$customer->displayName()} desbloqueado", $customer, ['discord' => $customer->discord_id]);

        return back()->with('success', "{$customer->displayName()} foi desbloqueado.");
    }
}
