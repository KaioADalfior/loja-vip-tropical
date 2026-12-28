<x-layouts.store title="Doar">
    <x-ui.page-hero eyebrow="Doação" title="Doe e ganhe Tropical Points" subtitle="Ajude a manter o servidor no ar. Cada R$ 1 doado vira 1 Tropical Point (TPP) na sua conta, para trocar por qualquer item da loja.">
        <div class="mt-6 inline-flex items-center gap-3 rounded-2xl bg-white px-5 py-3 ring-1 ring-sand-200">
            <span class="grid size-10 place-items-center rounded-xl bg-palm-50 text-palm-600"><x-icon name="coins" class="size-5" /></span>
            <span>
                <span class="block text-xs font-semibold uppercase tracking-wider text-ink-500">Seus Tropical Points</span>
                <span class="block text-2xl font-extrabold tracking-tight text-ink-950" data-balance>{{ $customer->formattedBalance() }}</span>
            </span>
        </div>
    </x-ui.page-hero>

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-[1fr_360px] lg:items-start">
        <section class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="doacao-title">
            <h2 id="doacao-title" class="text-lg font-extrabold tracking-tight text-ink-950">Quanto você quer doar?</h2>
            @if ($paymentsEnabled)
                <livewire:topup-form />
            @else
                <p class="mt-4 flex gap-3 rounded-2xl bg-sand-100 p-4 text-sm leading-6 text-bark-600">
                    <x-icon name="clock-3" class="mt-0.5 size-[18px]" />
                    <span><strong>Doações em breve.</strong> O pagamento online ainda não está disponível nesta loja e nada é cobrado. Fale com a equipe no Discord se precisar de ajuda.</span>
                </p>
            @endif
        </section>

        <aside class="space-y-4">
            <div class="rounded-3xl border border-sand-200 bg-white p-6">
                <h2 class="text-base font-extrabold tracking-tight text-ink-950">Como funciona</h2>
                <ol class="mt-3 list-inside list-decimal space-y-2 text-sm leading-6 text-ink-600 marker:font-semibold marker:text-ocean-600">
                    <li>Escolha quanto quer doar e clique em <strong class="text-ink-900">Doar</strong>.</li>
                    <li>Pague com <strong class="text-ink-900">Pix</strong> ou <strong class="text-ink-900">cartão</strong> na página segura da InfinitePay.</li>
                    <li>Os <strong class="text-ink-900">Tropical Points</strong> caem na sua conta assim que o pagamento é confirmado (R$ 1 = 1 TPP).</li>
                    <li>Troque seus TPP por itens da loja: o pedido já sai <strong class="text-ink-900">Pago</strong>.</li>
                </ol>
            </div>

            @if ($tiers)
                <div class="rounded-3xl border border-palm-100 bg-palm-50 p-6">
                    <h2 class="flex items-center gap-2 text-base font-extrabold tracking-tight text-palm-700"><x-icon name="gift" class="size-5" /> Bônus de doação</h2>
                    <ul class="mt-3 space-y-1.5 text-sm text-palm-700">
                        @foreach ($tiers as $tier)
                            <li>Doando a partir de <strong>{{ \App\Support\Money::brlShort($tier['min']) }}</strong>: <strong>+{{ $tier['percent'] }}%</strong> em TPP</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($recent->isNotEmpty())
                <div class="rounded-3xl border border-sand-200 bg-white p-6">
                    <h2 class="text-base font-extrabold tracking-tight text-ink-950">Últimas doações</h2>
                    <ul class="mt-3 divide-y divide-sand-200 text-sm">
                        @foreach ($recent as $topup)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <a href="{{ route('topups.show', $topup->code) }}" class="font-mono text-xs font-semibold text-ocean-700 hover:underline">{{ $topup->code }}</a>
                                <span class="font-semibold text-ink-900">{{ $topup->formattedCredit() }}</span>
                                <x-ui.badge :color="match ($topup->status) { 'paid' => 'palm', 'canceled' => 'red', default => 'sand' }">{{ $topup->statusLabel() }}</x-ui.badge>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
</x-layouts.store>
