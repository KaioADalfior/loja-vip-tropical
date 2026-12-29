<x-layouts.store :title="'Pedido '.$order->code">
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6">
        <div class="flex flex-col gap-5 rounded-3xl border border-sand-200 bg-white p-6 sm:flex-row sm:items-start sm:p-8">
            <span @class(['grid size-14 shrink-0 place-items-center rounded-2xl', 'bg-palm-50 text-palm-600' => $order->isPaid(), 'bg-ocean-50 text-ocean-700' => ! $order->isPaid()])>
                <x-icon :name="$order->isPaid() ? 'circle-check' : 'clock-3'" class="size-7" />
            </span>
            <div class="flex-1">
                <p class="eyebrow">Pedido <span class="font-mono">{{ $order->code }}</span></p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink-950 sm:text-3xl">{{ match ($order->status) {
                    \App\Models\Order::STATUS_PAID => 'Pedido concluído!',
                    \App\Models\Order::STATUS_REFUNDED => 'Pedido estornado',
                    \App\Models\Order::STATUS_CANCELED => 'Pedido cancelado',
                    default => 'Pedido registrado, '.$order->firstName().'!',
                } }}</h1>
                <p class="mt-2 text-[15px] leading-7 text-ink-600">
                    @if ($order->isPaid())
                        {{ $order->payment_provider === \App\Models\Order::PROVIDER_CREDITS ? 'Pago com seus Tropical Points.' : 'Pagamento confirmado.' }}
                        A equipe foi avisada e vai liberar seus itens no servidor.
                    @elseif ($order->status === \App\Models\Order::STATUS_REFUNDED)
                        Os Tropical Points deste pedido voltaram para a sua conta. Em caso de dúvida, fale com a equipe no Discord.
                    @elseif ($order->status === \App\Models\Order::STATUS_CANCELED)
                        Este pedido foi cancelado. Em caso de dúvida, fale com a equipe no Discord.
                    @else
                        Guarde o código <strong class="text-ink-900">{{ $order->code }}</strong>. Este pedido é anterior aos Tropical Points: fale com a equipe no Discord para concluí-lo.
                    @endif
                </p>
            </div>
            <x-ui.badge :color="match ($order->status) { \App\Models\Order::STATUS_PAID => 'palm', \App\Models\Order::STATUS_CANCELED => 'red', \App\Models\Order::STATUS_REFUNDED => 'ocean', default => 'sand' }" class="self-start">{{ $order->statusLabel() }}</x-ui.badge>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <section class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="itens-title">
                <h2 id="itens-title" class="text-lg font-extrabold tracking-tight text-ink-950">Itens</h2>
                <ul class="mt-4 divide-y divide-sand-200 text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-4 py-3">
                            <span><strong class="font-semibold">{{ $item->quantity }}×</strong> {{ $item->product_name }} <small class="block text-xs text-ink-500">{{ $item->category_name }}</small></span>
                            <span class="font-semibold text-ink-900">{{ $item->formattedTotal() }}</span>
                        </li>
                    @endforeach
                </ul>
                @if ($order->hasDiscount())
                    <dl class="mt-2 space-y-1.5 border-t border-sand-200 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-600">Subtotal</dt><dd class="font-semibold text-ink-900">{{ $order->formattedSubtotal() }}</dd></div>
                        <div class="flex justify-between"><dt class="flex items-center gap-1.5 text-palm-700"><x-icon name="ticket" class="size-4" /> Cupom {{ $order->couponLabel() }}</dt><dd class="font-semibold text-palm-700">− {{ $order->formattedDiscount() }}</dd></div>
                    </dl>
                @endif
                <div class="mt-2 flex items-baseline justify-between border-t border-sand-200 pt-4">
                    <span class="font-semibold">Total</span><span class="text-2xl font-extrabold tracking-tight">{{ $order->formattedTotal() }}</span>
                </div>

                @if ($order->deliveries->isNotEmpty())
                    <div class="mt-6 border-t border-sand-200 pt-4">
                        <h3 class="flex items-center gap-2 font-semibold text-ink-900"><x-icon name="truck" class="size-[18px]" /> Entrega na cidade</h3>
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach ($order->deliveries as $delivery)
                                <li class="flex justify-between gap-3">
                                    <span class="text-ink-600">{{ $delivery->product_name }}</span>
                                    <span @class([
                                        'font-semibold',
                                        'text-palm-700' => $delivery->status === \App\Models\Delivery::DELIVERED,
                                        'text-ink-500' => $delivery->status !== \App\Models\Delivery::DELIVERED,
                                    ])>{{ match ($delivery->status) {
                                        \App\Models\Delivery::DELIVERED => 'Entregue',
                                        \App\Models\Delivery::CANCELED => 'Cancelada',
                                        \App\Models\Delivery::FAILED => 'Em análise pela equipe',
                                        default => 'A caminho',
                                    } }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs text-ink-500">Itens de inventário chegam quando você estiver na cidade com o passaporte {{ $order->character_id }}.</p>
                    </div>
                @endif
            </section>

            <aside class="space-y-4 rounded-3xl border border-sand-200 bg-white p-6" aria-labelledby="dados-title">
                <h2 id="dados-title" class="text-lg font-extrabold tracking-tight text-ink-950">Seus dados</h2>
                <dl class="divide-y divide-sand-200 text-sm">
                    @foreach (array_filter([
                        'Nome' => $order->customer_name,
                        'CPF' => $order->maskedCpf(),
                        'ID do Discord' => $order->discord_id,
                        'ID do personagem' => $order->character_id,
                        'E-mail' => $order->maskedEmail(),
                        'WhatsApp' => $order->maskedPhone(),
                    ]) as $label => $value)
                        <div class="flex justify-between gap-3 py-2.5"><dt class="text-ink-500">{{ $label }}</dt><dd class="text-right font-medium text-ink-900">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($store->discordUrl())
                    <x-ui.button :href="$store->discordUrl()" variant="secondary" icon="discord" external block>Falar com a equipe</x-ui.button>
                @endif
                @auth('customer')
                    <x-ui.button :href="route('account.show')" variant="secondary" icon="user" block>Meus pedidos</x-ui.button>
                @endauth
                <x-ui.button :href="route('products.index')" icon="store" block>Voltar à loja</x-ui.button>
            </aside>
        </div>
    </div>
</x-layouts.store>
