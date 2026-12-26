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
                            <tr><th scope="row" colspan="4" class="num">Total do pedido</th><td class="num admin-money"><strong>{{ $order->formattedTotal() }}</strong></td></tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="credit-card" /> Pagamento</h2>
                <dl class="admin-dl">
                    <div><dt>Situação</dt><dd>{{ $order->statusLabel() }}</dd></div>
                    @if ($order->payment_ref)
                        <div><dt>Forma</dt><dd>Pix · {{ $order->payment_provider === 'mercadopago' ? 'Mercado Pago' : $order->payment_provider }}</dd></div>
                        <div><dt>ID no provedor</dt><dd><code>{{ $order->payment_ref }}</code></dd></div>
                    @endif
                    @if ($order->pix_expires_at && $order->isPending())
                        <div><dt>Pix válido até</dt><dd>{{ $order->pix_expires_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if ($order->pix_expires_at->isPast()) <span class="admin-badge discord-failed">Vencido</span>@endif</dd></div>
                    @endif
                    @if ($order->payment_error && $order->isPending())
                        <div><dt>Erro ao gerar Pix</dt><dd class="admin-log-error">{{ $order->payment_error }}</dd></div>
                    @endif
                    @if ($order->paid_at)
                        <div><dt>Pago em</dt><dd>{{ $order->paid_at->format('d/m/Y H:i:s') }}</dd></div>
                    @endif
                    @if ($order->canceled_at)
                        <div><dt>Cancelado em</dt><dd>{{ $order->canceled_at->format('d/m/Y H:i:s') }}</dd></div>
                    @endif
                </dl>
                @if ($order->isPending() && $store->paymentsEnabled() && $order->payment_ref)
                    <p class="admin-card__text">A confirmação chega sozinha pelo webhook do Mercado Pago. Se o jogador diz que pagou e nada mudou, confira agora:</p>
                    <form method="POST" action="{{ route('admin.orders.sync-payment', $order) }}">
                        @csrf
                        <x-ui.button type="submit" variant="ghost" size="sm" icon="refresh-cw">Conferir no Mercado Pago</x-ui.button>
                    </form>
                @elseif ($order->isPending() && ! $store->paymentsEnabled())
                    <p class="admin-card__text">O Mercado Pago não está configurado (MP_ACCESS_TOKEN no .env). Sem ele, os pedidos ficam aguardando pagamento.</p>
                @endif
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="webhook" /> Avisos no Discord</h2>
                <ul class="admin-notify-list">
                    @foreach (\App\Models\DiscordWebhook::EVENTS as $event => [$label])
                        @php $n = $order->notifications->firstWhere('event', $event); @endphp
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
                    <div>
                        <dt>CPF</dt>
                        <dd>
                            @if ($revealedCpf)
                                <code class="admin-cpf">{{ $revealedCpf }}</code>
                            @else
                                <code class="admin-cpf">{{ $order->maskedCpf() }}</code>
                                @can('manage-settings')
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
                <p class="admin-card__text">Dados pessoais protegidos pela LGPD. Use apenas para atender este pedido.@can('manage-settings') Ver o CPF completo fica registrado nos logs.@endcan</p>
            </section>

            @if ($order->isPending())
                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Cancelar o pedido {{ $order->code }}?">
                    @csrf
                    <x-ui.button type="submit" variant="ghost" icon="x" class="admin-btn-danger">Cancelar pedido</x-ui.button>
                </form>
            @endif

        </aside>
    </div>
</x-layouts.admin>
