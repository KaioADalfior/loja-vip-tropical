<x-layouts.admin :title="$customer->displayName()">
    <x-admin.page-header :title="$customer->displayName()" :subtitle="'@'.$customer->discord_username.' · conta criada em '.$customer->created_at->format('d/m/Y')" :back="route('admin.customers.index')">
        <x-slot:actions>
            @if ($customer->is_blocked)
                <span class="admin-badge admin-badge--lg discord-failed">Bloqueado</span>
            @endif
            <span class="admin-badge admin-badge--lg order-paid">Saldo {{ $customer->formattedBalance() }}</span>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="admin-form admin-form--split">
        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="coins" /> Extrato de Tropical Points</h2>
                @if ($transactions->isEmpty())
                    <p class="admin-card__text">Nenhuma movimentação.</p>
                @else
                    <div class="admin-table-wrap admin-table-wrap--flat">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">Data</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Descrição</th>
                                    <th scope="col" class="num">Valor</th>
                                    <th scope="col" class="num">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transactions as $entry)
                                    <tr>
                                        <td class="admin-muted nowrap">{{ $entry->created_at->format('d/m/Y H:i') }}</td>
                                        <td>{{ $entry->typeLabel() }}</td>
                                        <td>
                                            @if ($entry->order)
                                                <a href="{{ route('admin.orders.show', $entry->order) }}" class="admin-link">{{ $entry->description }}</a>
                                            @elseif ($entry->topup)
                                                <a href="{{ route('admin.topups.show', $entry->topup) }}" class="admin-link">{{ $entry->description }}</a>
                                            @else
                                                {{ $entry->description }}
                                            @endif
                                            @if ($entry->admin)<small class="admin-muted admin-block">por {{ $entry->admin->name }}</small>@endif
                                        </td>
                                        <td @class(['num', 'admin-money' => $entry->amount_cents > 0])>{{ $entry->formattedAmount() }}</td>
                                        <td class="num">{{ \App\Support\Points::format($entry->balance_after_cents) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $transactions->onEachSide(1)->links('components.ui.pagination') }}
                @endif
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="receipt" /> Pedidos</h2>
                @forelse ($orders as $order)
                    <p class="admin-row-line">
                        <a href="{{ route('admin.orders.show', $order) }}" class="admin-link"><strong>{{ $order->code }}</strong></a>
                        <span class="admin-muted">{{ $order->created_at->format('d/m/Y H:i') }}</span>
                        <span class="admin-money">{{ $order->formattedTotal() }}</span>
                        <span class="admin-badge order-{{ $order->status }}">{{ $order->statusLabel() }}</span>
                    </p>
                @empty
                    <p class="admin-card__text">Nenhum pedido.</p>
                @endforelse
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="heart" /> Doações</h2>
                @forelse ($topups as $topup)
                    <p class="admin-row-line">
                        <a href="{{ route('admin.topups.show', $topup) }}" class="admin-link"><strong>{{ $topup->code }}</strong></a>
                        <span class="admin-muted">{{ $topup->created_at->format('d/m/Y H:i') }}</span>
                        <span class="admin-money">{{ $topup->formattedCredit() }}</span>
                        <span class="admin-badge topup-{{ $topup->status }}">{{ $topup->statusLabel() }}</span>
                    </p>
                @empty
                    <p class="admin-card__text">Nenhuma doação.</p>
                @endforelse
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="user" /> Conta</h2>
                <dl class="admin-dl">
                    <div><dt>Discord</dt><dd>{{ '@'.$customer->discord_username }}</dd></div>
                    <div><dt>ID do Discord</dt><dd><code>{{ $customer->discord_id }}</code></dd></div>
                    <div><dt>Nome completo</dt><dd>{{ $customer->name ?? '—' }}</dd></div>
                    <div><dt>CPF</dt><dd><code class="admin-cpf">{{ $customer->maskedCpf() }}</code></dd></div>
                    <div><dt>E-mail</dt><dd>{{ $customer->maskedEmail() ?? '—' }}</dd></div>
                    <div><dt>WhatsApp</dt><dd>{{ $customer->maskedPhone() ?? '—' }}</dd></div>
                    <div><dt>ID do personagem</dt><dd>{{ $customer->character_id ?? '—' }}</dd></div>
                    <div><dt>Último acesso</dt><dd>{{ $customer->last_login_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                    @if ($customer->is_blocked)
                        <div><dt>Motivo do bloqueio</dt><dd>{{ $customer->blocked_reason }}</dd></div>
                    @endif
                </dl>
                <p class="admin-card__text">Dados completos de cada compra ficam no pedido (LGPD).</p>
            </section>

            @can('area.customers.balance')
                <section class="admin-card">
                    <h2 class="admin-card__title"><x-icon name="sliders-horizontal" /> Ajustar saldo</h2>
                    <p class="admin-card__text">Use para TPP de evento, correções ou devoluções. Fica no extrato do jogador e nos Logs.</p>
                    <form method="POST" action="{{ route('admin.customers.adjust', $customer) }}" class="admin-stack" data-confirm="Confirmar o ajuste de saldo de {{ $customer->displayName() }}?">
                        @csrf
                        <x-admin.field name="direction" label="Tipo" required>
                            <div class="field field--select">
                                <x-icon name="arrow-down-up" class="field__icon" />
                                <select id="direction" name="direction">
                                    <option value="credit" @selected(old('direction') !== 'debit')>Adicionar TPP</option>
                                    <option value="debit" @selected(old('direction') === 'debit')>Remover TPP</option>
                                </select>
                            </div>
                        </x-admin.field>
                        <x-admin.field name="amount" label="Valor (TPP)" required>
                            <input type="text" id="amount" name="amount" value="{{ old('amount') }}" inputmode="decimal" maxlength="8" placeholder="10" required>
                        </x-admin.field>
                        <x-admin.field name="reason" label="Motivo" required hint="Ex.: prêmio do evento de sábado.">
                            <input type="text" id="reason" name="reason" value="{{ old('reason') }}" maxlength="200" required>
                        </x-admin.field>
                        <x-ui.button type="submit" size="sm" icon="check">Aplicar ajuste</x-ui.button>
                    </form>
                </section>
            @endcan

            @can('area.customers.block')
                <section class="admin-card">
                    <h2 class="admin-card__title"><x-icon name="shield-alert" /> Acesso</h2>
                    @if ($customer->is_blocked)
                        <form method="POST" action="{{ route('admin.customers.unblock', $customer) }}">
                            @csrf
                            <x-ui.button type="submit" variant="ghost" size="sm" icon="check">Desbloquear jogador</x-ui.button>
                        </form>
                    @else
                        <p class="admin-card__text">Bloqueado, o jogador não consegue entrar nem comprar. O saldo fica guardado.</p>
                        <form method="POST" action="{{ route('admin.customers.block', $customer) }}" class="admin-stack" data-confirm="Bloquear {{ $customer->displayName() }}?">
                            @csrf
                            <x-admin.field name="block_reason" for="block-reason" label="Motivo" required>
                                <input type="text" id="block-reason" name="block_reason" maxlength="200" required>
                            </x-admin.field>
                            <x-ui.button type="submit" variant="ghost" size="sm" icon="x" class="admin-btn-danger">Bloquear jogador</x-ui.button>
                        </form>
                    @endif
                </section>
            @endcan
        </aside>
    </div>
</x-layouts.admin>
