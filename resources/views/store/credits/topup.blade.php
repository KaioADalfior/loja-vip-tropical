<x-layouts.store :title="'Recarga '.$topup->code">
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-10 sm:px-6">
        <div class="flex flex-col gap-5 rounded-3xl border border-sand-200 bg-white p-6 sm:flex-row sm:items-start sm:p-8">
            <span @class(['grid size-14 shrink-0 place-items-center rounded-2xl', 'bg-palm-50 text-palm-600' => $topup->isPaid(), 'bg-ocean-50 text-ocean-700' => ! $topup->isPaid()])>
                <x-icon :name="$topup->isPaid() ? 'circle-check' : 'wallet'" class="size-7" />
            </span>
            <div class="flex-1">
                <p class="eyebrow">Recarga <span class="font-mono">{{ $topup->code }}</span></p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink-950 sm:text-3xl">
                    {{ $topup->isPaid() ? 'Créditos na conta!' : ($topup->status === 'canceled' ? 'Recarga cancelada' : 'Falta só pagar') }}
                </h1>
                <p class="mt-2 text-[15px] leading-7 text-ink-600">
                    @if ($topup->isPaid())
                        {{ $topup->formattedCredit() }} em créditos foram adicionados ao seu saldo. Agora é só escolher seus produtos.
                    @elseif ($topup->status === 'canceled')
                        O prazo para pagar esta recarga terminou. Se você pagou, fale com a equipe no Discord informando o código <strong class="text-ink-900">{{ $topup->code }}</strong>.
                    @else
                        Pague com Pix ou cartão para receber {{ $topup->formattedCredit() }} em créditos. Esta página atualiza sozinha.
                    @endif
                </p>
            </div>
            <x-ui.badge :color="match ($topup->status) { 'paid' => 'palm', 'canceled' => 'red', default => 'sand' }" class="self-start">{{ $topup->statusLabel() }}</x-ui.badge>
        </div>

        @if ($topup->isPending() && $paymentsEnabled)
            <livewire:topup-status :code="$topup->code" />
        @endif

        <div class="grid gap-6 sm:grid-cols-2">
            <section class="rounded-3xl border border-sand-200 bg-white p-6" aria-labelledby="resumo-title">
                <h2 id="resumo-title" class="text-lg font-extrabold tracking-tight text-ink-950">Resumo</h2>
                <dl class="mt-4 divide-y divide-sand-200 text-sm">
                    <div class="flex justify-between py-2.5"><dt class="text-ink-500">Valor</dt><dd class="font-semibold text-ink-900">{{ $topup->formattedAmount() }}</dd></div>
                    @if ($topup->bonus_cents > 0)
                        <div class="flex justify-between py-2.5"><dt class="text-ink-500">Bônus</dt><dd class="font-semibold text-palm-700">+ {{ $topup->formattedBonus() }}</dd></div>
                    @endif
                    <div class="flex justify-between py-2.5"><dt class="text-ink-500">Créditos</dt><dd class="text-lg font-extrabold text-ink-950">{{ $topup->formattedCredit() }}</dd></div>
                    @if ($topup->paymentMethodLabel())
                        <div class="flex justify-between py-2.5"><dt class="text-ink-500">Forma de pagamento</dt><dd class="font-semibold text-ink-900">{{ $topup->paymentMethodLabel() }}</dd></div>
                    @endif
                </dl>
            </section>
            <section class="flex flex-col gap-3 rounded-3xl border border-sand-200 bg-white p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-950">Seu saldo</h2>
                <p class="text-3xl font-extrabold tracking-tight text-ink-950">{{ auth('customer')->user()->formattedBalance() }}</p>
                <x-ui.button :href="route('products.index')" icon="store" block class="mt-auto">Ver produtos</x-ui.button>
                <x-ui.button :href="route('account.show')" variant="secondary" icon="user" block>Minha conta</x-ui.button>
            </section>
        </div>
    </div>
</x-layouts.store>
