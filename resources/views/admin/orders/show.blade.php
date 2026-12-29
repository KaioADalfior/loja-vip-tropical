<x-layouts.admin :title="'Pedido '.$order->code">
    <x-admin.page-header :title="'Pedido '.$order->code" :subtitle="'Registrado em '.$order->created_at->format('d/m/Y \à\s H:i')" :back="route('admin.orders.index')">
        <x-slot:actions>
            <span class="admin-badge admin-badge--lg order-{{ $order->status }}">{{ $order->statusLabel() }}</span>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="admin-form admin-form--split">
        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="package" /> Itens</h2>
                <div class="admin-table-wrap admin-table-wrap--flat">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Produto</th>
                                <th scope="col">Categoria</th>
                                <th scope="col" class="num">Qtd.</th>
                                <th scope="col" class="num">Unitário</th>
                                <th scope="col" class="num">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        @if ($item->product)
                                            <a href="{{ route('admin.products.edit', $item->product) }}" class="admin-link">{{ $item->product_name }}</a>
                                        @else
                                            {{ $item->product_name }} <small class="admin-muted">(excluído)</small>
                                        @endif
                                    </td>
                                    <td class="admin-muted">{{ $item->category_name }}</td>
                                    <td class="num">{{ $item->quantity }}</td>
                                    <td class="num">{{ $item->formattedUnitPrice() }}</td>
                                    <td class="num admin-money">{{ $item->formattedTotal() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @if ($order->hasDiscount())
                                <tr><th scope="row" colspan="4" class="num">Subtotal</th><td class="num admin-money">{{ $order->formattedSubtotal() }}</td></tr>
                                <tr>
                                    <th scope="row" colspan="4" class="num">
                                        Cupom
                                        @if ($order->coupon && auth('admin')->user()?->can('area.coupons'))
                                            <a href="{{ route('admin.coupons.edit', $order->coupon) }}" class="admin-link">{{ $order->couponLabel() }}</a>
                                        @else
                                            {{ $order->couponLabel() }}
                                        @endif
                                    </th>
                                    <td class="num admin-money">− {{ $order->formattedDiscount() }}</td>
                                </tr>
                            @endif
                            <tr><th scope="row" colspan="4" class="num">Total do pedido</th><td class="num admin-money"><strong>{{ $order->formattedTotal() }}</strong></td></tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="credit-card" /> Pagamento</h2>
                <dl class="admin-dl">
                    <div><dt>Situação</dt><dd>{{ $order->statusLabel() }}</dd></div>
                    @if ($order->paymentProviderLabel())
                        <div><dt>Provedor</dt><dd>{{ $order->paymentProviderLabel() }}@if ($order->paymentMethodLabel()) · {{ $order->paymentMethodLabel() }}@endif</dd></div>
                    @endif
                    @if ($order->payment_nsu)
                        <div><dt>Transação (NSU)</dt><dd><code>{{ $order->payment_nsu }}</code></dd></div>
                    @endif
                    @if ($order->payment_ref)
                        <div><dt>Cobrança</dt><dd><code>{{ $order->payment_ref }}</code></dd></div>
                    @endif
                    @if ($order->payment_receipt_url)
                        <div><dt>Comprovante</dt><dd><a href="{{ $order->payment_receipt_url }}" target="_blank" rel="noopener noreferrer">Abrir na InfinitePay</a></dd></div>
                    @endif
                    @if ($order->payment_expires_at && $order->isPending())
                        <div><dt>Pagar até</dt><dd>{{ $order->payment_expires_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if ($order->payment_expires_at->isPast()) <span class="admin-badge discord-failed">Vencido</span>@endif</dd></div>
                    @endif
                    @if ($order->payment_error && $order->isPending())
                        <div><dt>Erro ao gerar o link</dt><dd class="admin-log-error">{{ $order->payment_error }}</dd></div>
                    @endif
                    @if ($order->paid_at)
                        <div><dt>Pago em</dt><dd>{{ $order->paid_at->format('d/m/Y H:i:s') }}</dd></div>
                    @endif
                    @if ($order->canceled_at)
                        <div><dt>Cancelado em</dt><dd>{{ $order->canceled_at->format('d/m/Y H:i:s') }}</dd></div>
                    @endif
                </dl>
                @if ($order->isPaid() && $order->payment_provider === \App\Models\Order::PROVIDER_CREDITS)
                    <p class="admin-card__text">Pago com os Tropical Points do jogador. Se o item não puder ser entregue, o Dono pode estornar os TPP para a conta dele.</p>
                @elseif ($order->status === \App\Models\Order::STATUS_REFUNDED)
                    <p class="admin-card__text">Os Tropical Points deste pedido voltaram para a conta do jogador.</p>
                @endif
            </section>

            @if ($order->deliveries->isNotEmpty())
                <section class="admin-card">
                    <h2 class="admin-card__title"><x-icon name="truck" /> Entrega na cidade</h2>
                    <p class="admin-card__text">Feita automaticamente pelo servidor no passaporte <strong>{{ $order->character_id ?: '—' }}</strong>, conferindo o Discord do jogador.</p>
                    <ul class="admin-notify-list">
                        @foreach ($order->deliveries as $delivery)
                            <li>
                                <span>
                                    <strong>{{ $delivery->product_name }}</strong>
                                    <span class="admin-badge delivery-{{ $delivery->status }}">{{ $delivery->statusLabel() }}</span>
                                </span>
                                @if (! auth('admin')->user()->can('area.orders.deliveries'))
                                    {{-- Sem a permissão "Entregas na cidade": só acompanha. --}}
                                @elseif (in_array($delivery->status, [\App\Models\Delivery::FAILED, \App\Models\Delivery::CANCELED], true))
                                    <form method="POST" action="{{ route('admin.orders.deliveries.retry', [$order, $delivery]) }}" data-confirm="Enviar de novo a entrega de {{ $delivery->product_name }} para o servidor?">
                                        @csrf
                                        <button type="submit" class="admin-link-btn"><x-icon name="refresh-cw" /> Entregar de novo</button>
                                    </form>
                                @elseif ($delivery->status === \App\Models\Delivery::PENDING)
                                    <form method="POST" action="{{ route('admin.orders.deliveries.cancel', [$order, $delivery]) }}" data-confirm="Cancelar a entrega de {{ $delivery->product_name }}? O servidor não vai mais entregar este item.">
                                        @csrf
                                        <button type="submit" class="admin-link-btn"><x-icon name="x" /> Cancelar entrega</button>
                                    </form>
                                @endif
                                <small>{{ $delivery->description() }} · <code>{{ $delivery->code }}</code></small>
                                @if ($delivery->last_error && $delivery->status !== \App\Models\Delivery::DELIVERED)
                                    <small class="admin-log-error">{{ $delivery->last_error }}@if ($delivery->attempts) ({{ $delivery->attempts }} {{ $delivery->attempts === 1 ? 'tentativa' : 'tentativas' }})@endif</small>
                                @endif
                                @if ($delivery->delivered_at)
                                    <small>Entregue em {{ $delivery->delivered_at->format('d/m/Y H:i:s') }}@if ($delivery->server_note) · {{ $delivery->server_note }}@endif</small>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="webhook" /> Avisos no Discord</h2>
                <ul class="admin-notify-list">
                    @foreach (\App\Models\DiscordWebhook::ORDER_EVENTS as $event)
                        @php $label = \App\Models\DiscordWebhook::label($event); $n = $order->notifications->firstWhere('event', $event); @endphp
                        <li>
                            <span>
                                <strong>{{ $label }}</strong>
                                @if ($n)
                                    <span class="admin-badge discord-{{ $n->status }}">{{ $n->statusLabel() }}</span>
                                @else
                                    <span class="admin-muted">—</span>
                                @endif
                            </span>
                            @if ($n && $n->status !== 'pending')
                                <form method="POST" action="{{ route('admin.orders.resend-discord', [$order, $event]) }}">
                                    @csrf
                                    <button type="submit" class="admin-link-btn"><x-icon name="refresh-cw" /> Reenviar</button>
                                </form>
                            @endif
                            @if ($n?->error)
                                <small class="admin-log-error">{{ $n->error }}</small>
                            @elseif ($n?->sent_at)
                                <small>Enviado em {{ $n->sent_at->format('d/m/Y H:i:s') }}</small>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="user" /> Jogador</h2>
                <dl class="admin-dl">
                    <div><dt>Nome completo</dt><dd>{{ $order->customer_name }}</dd></div>
                    @if ($order->customer)
                        <div><dt>Conta</dt><dd><a href="{{ route('admin.customers.show', $order->customer) }}" class="admin-link">{{ $order->customer->displayName() }}</a></dd></div>
                    @endif
                    <div>
                        <dt>CPF</dt>
                        <dd>
                            @if ($revealedCpf)
                                <code class="admin-cpf">{{ $revealedCpf }}</code>
                            @else
                                <code class="admin-cpf">{{ $order->maskedCpf() }}</code>
                                @can('area.orders.cpf')
                                    <form method="POST" action="{{ route('admin.orders.reveal-cpf', $order) }}" class="admin-inline-form">
                                        @csrf
                                        <button type="submit" class="admin-link-btn"><x-icon name="eye" /> Mostrar</button>
                                    </form>
                                @endcan
                            @endif
                        </dd>
                    </div>
                    <div><dt>ID do Discord</dt><dd><code>{{ $order->discord_id }}</code></dd></div>
                    <div><dt>ID do personagem</dt><dd>{{ $order->character_id ?? '—' }}</dd></div>
                    <div><dt>E-mail</dt><dd>{{ $order->customer_email ?? '—' }}</dd></div>
                    <div><dt>WhatsApp</dt><dd>{{ \App\Support\Mask::formatPhone($order->customer_phone) ?? '—' }}</dd></div>
                    <div><dt>IP</dt><dd class="admin-muted">{{ $order->ip_address ?? '—' }}</dd></div>
                </dl>
                <p class="admin-card__text">Dados pessoais protegidos pela LGPD. Use apenas para atender este pedido.@can('area.orders.cpf') Ver o CPF completo fica registrado nos logs.@endcan</p>
            </section>

            @if ($order->isPaid() && $order->payment_provider === \App\Models\Order::PROVIDER_CREDITS && $order->customer_id)
                @can('area.orders.refund')
                    <form method="POST" action="{{ route('admin.orders.refund', $order) }}" data-confirm="Estornar {{ $order->formattedTotal() }} para a conta do jogador e cancelar o pedido {{ $order->code }}?">
                        @csrf
                        <x-ui.button type="submit" variant="ghost" icon="refresh-cw" class="admin-btn-danger">Estornar em TPP</x-ui.button>
                    </form>
                @endcan
            @endif

            @if ($order->isPending())
                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Cancelar o pedido {{ $order->code }}?">
                    @csrf
                    <x-ui.button type="submit" variant="ghost" icon="x" class="admin-btn-danger">Cancelar pedido</x-ui.button>
                </form>
            @endif

        </aside>
    </div>
</x-layouts.admin>
