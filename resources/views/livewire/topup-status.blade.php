<section class="payment-box rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="payment-title" @if ($topup->hasPaymentLink()) wire:poll.5s="check" @endif>
    @if ($topup->hasPaymentLink())
        <div class="grid gap-8 md:grid-cols-[1fr_280px] md:items-center">
            <div>
                <h2 id="payment-title" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink-950"><x-icon name="wallet" class="size-5 text-ocean-600" /> Pague com Pix ou cartão</h2>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-ink-950">{{ $topup->formattedAmount() }}</p>
                <ol class="mt-4 list-inside list-decimal space-y-1.5 text-sm text-ink-600 marker:font-semibold marker:text-ocean-600">
                    <li>Clique em <strong class="text-ink-900">Pagar agora</strong>: você vai para a página segura da InfinitePay.</li>
                    <li>Escolha <strong class="text-ink-900">Pix</strong> ou <strong class="text-ink-900">cartão de crédito em até 12x</strong> e conclua.</li>
                    <li>Você volta para cá e os Tropical Points caem na sua conta sozinhos.</li>
                </ol>
            </div>
            <div class="space-y-3">
                <a href="{{ $topup->payment_url }}" rel="noopener noreferrer" class="inline-flex h-14 w-full items-center justify-center gap-2 rounded-2xl bg-ocean-600 px-6 text-base font-bold text-white shadow-lg shadow-ocean-600/20 transition hover:bg-ocean-700" data-payment-link>
                    <x-icon name="lock" class="size-5" /> Pagar agora
                </a>
                <p class="flex items-center justify-center gap-2 text-xs text-ink-500">
                    <x-icon name="pix" class="size-4 text-palm-600" label="Pix" /> <x-icon name="credit-card" class="size-4" /> Pagamento processado pela InfinitePay
                </p>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-sand-200 pt-4 text-sm">
            @if ($topup->payment_expires_at)
                <p class="flex items-center gap-1.5 text-ink-500"><x-icon name="clock-3" class="size-4" /> Pague até {{ $topup->payment_expires_at->timezone(config('app.timezone'))->format('d/m \à\s H:i') }}</p>
            @endif
            <p class="flex items-center gap-2 font-semibold text-ocean-700" role="status" aria-live="polite">
                <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-ocean-400 opacity-75"></span><span class="relative inline-flex size-2.5 rounded-full bg-ocean-600"></span></span>
                Aguardando pagamento…
            </p>
        </div>
    @elseif ($topup->payment_expires_at?->isPast())
        <h2 id="payment-title" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink-950"><x-icon name="clock-3" class="size-5 text-bark-600" /> Prazo de pagamento encerrado</h2>
        <p class="mt-2 text-sm text-ink-600">O prazo para pagar esta doação terminou. Faça uma nova doação ou, se você já pagou, fale com a equipe no Discord informando o código <strong class="text-ink-900">{{ $topup->code }}</strong>.</p>
    @else
        <h2 id="payment-title" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink-950"><x-icon name="wallet" class="size-5 text-ocean-600" /> Pagamento</h2>
        <p class="mt-2 text-sm text-ink-600">{{ $topup->payment_error ?? 'O link de pagamento desta doação não está disponível no momento.' }}</p>
        <form method="POST" action="{{ route('topups.payment-link', $topup->code) }}" class="mt-5">
            @csrf
            <x-ui.button type="submit" size="lg" icon="refresh-cw">Gerar link novamente</x-ui.button>
        </form>
    @endif
</section>
