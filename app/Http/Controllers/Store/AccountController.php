<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Minha conta: Tropical Points, extrato, pedidos, doações e dados para as compras. */
class AccountController extends Controller
{
    public function show(): View
    {
        $customer = Auth::guard('customer')->user();

        return view('store.account', [
            'customer' => $customer,
            'transactions' => $customer->transactions()->latest('id')->paginate(10, pageName: 'extrato')->withQueryString(),
            'orders' => $customer->orders()->withCount('items')->latest('id')->limit(10)->get(),
            'topups' => $customer->topups()->latest('id')->limit(10)->get(),
        ]);
    }

    public function updateProfile(ProfileRequest $request): RedirectResponse
    {
        Auth::guard('customer')->user()->fill($request->profile())->save();

        return redirect()->to(route('account.show').'#dados')->with('notice', 'Seus dados foram atualizados.');
    }
}
