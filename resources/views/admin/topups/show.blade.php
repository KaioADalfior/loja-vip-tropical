<x-layouts.admin :title="'Doação '.$topup->code">
    <x-admin.page-header :title="'Doação '.$topup->code" :subtitle="'Criada em '.$topup->created_at->format('d/m/Y \à\s H:i')" :back="route('admin.topups.index')">
        <x-slot:actions>
            <span class="admin-badge admin-badge--lg topup-{{ $topup->status }}">{{ $topup->statusLabel() }}</span>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="admin-form admin-form--split">
        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="credit-card" /> Pagamento</h2>
                <dl class="admin-dl">
                    <div><dt>Valor pago</dt><dd class="admin-money">{{ $topup->formattedAmount() }}</dd></div>
                    <div><dt>Bônus</dt><dd>{{ $topup->bonus_cents ? '+ '.$topup->formattedBonus() : '—' }}</dd></div>
                    <div><dt>Tropical Points</dt><dd><strong>{{ $topup->formattedCredit() }}</strong></dd></div>
                    <div><dt>Provedor</dt><dd>InfinitePay{{ $topup->paymentMethodLabel() ? ' · '.$topup->paymentMethodLabel() : '' }}</dd></div>
                    @if ($topup->payment_nsu)<div><dt>Transação (NSU)</dt><dd><code>{{ $topup->payment_nsu }}</code></dd></div>@endif
                    @if ($topup->payment_ref)<div><dt>Cobrança</dt><dd><code>{{ $topup->payment_ref }}</code></dd></div>@endif
                    @if ($topup->payment_receipt_url)
                        <div><dt>Comprovante</dt><dd><a href="{{ $topup->payment_receipt_url }}" target="_blank" rel="noopener noreferrer">Abrir na InfinitePay</a></dd></div>
                    @endif
                    @if ($topup->payment_expires_at && $topup->isPending())
                        <div><dt>Pagar até</dt><dd>{{ $topup->payment_expires_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if ($topup->payment_expires_at->isPast()) <span class="admin-badge discord-failed">Vencido</span>@endif</dd></div>
                    @endif
                    @if ($topup->payment_error && $topup->isPending())
                        <div><dt>Erro ao gerar o link</dt><dd class="admin-log-error">{{ $topup->payment_error }}</dd></div>
                    @endif
                    @if ($topup->paid_at)<div><dt>Paga em</dt><dd>{{ $topup->paid_at->format('d/m/Y H:i:s') }}</dd></div>@endif
                    @if ($topup->canceled_at)<div><dt>Cancelada em</dt><dd>{{ $topup->canceled_at->format('d/m/Y H:i:s') }}</dd></div>@endif
                    <div><dt>Aviso no Discord</dt><dd>
                        @if ($topup->discord_status)
                            <span class="admin-badge discord-{{ $topup->discord_status }}">{{ ['sent' => 'Enviado', 'skipped' => 'Não enviado', 'failed' => 'Falhou', 'pending' => 'Enviando'][$topup->discord_status] ?? $topup->discord_status }}</span>
                            @if ($topup->discord_error)<small class="admin-log-error admin-block">{{ $topup->discord_error }}</small>@endif
                        @else
                            —
                        @endif
                    </dd></div>
                </dl>
                @if ($topup->isPending() && $topup->payment_nsu)
                    <p class="admin-card__text">A InfinitePay avisou um pagamento que ainda não foi confirmado (a API dela não respondeu). Confira agora:</p>
                    <form method="POST" action="{{ route('admin.topups.check', $topup) }}">
                        @csrf
                        <x-ui.button type="submit" variant="ghost" size="sm" icon="refresh-cw">Conferir na InfinitePay</x-ui.button>
                    </form>
                @elseif ($topup->isPending())
                    <p class="admin-card__text">Os Tropical Points entram sozinhos quando o jogador conclui o pagamento na InfinitePay. O painel não credita doações manualmente.</p>
                @endif
            </section>
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="user" /> Jogador</h2>
                @if ($topup->customer)
                    <dl class="admin-dl">
                        <div><dt>Discord</dt><dd><a href="{{ route('admin.customers.show', $topup->customer) }}" class="admin-link">{{ $topup->customer->displayName() }}</a></dd></div>
                        <div><dt>ID do Discord</dt><dd><code>{{ $topup->customer->discord_id }}</code></dd></div>
                        <div><dt>Saldo atual</dt><dd class="admin-money">{{ $topup->customer->formattedBalance() }}</dd></div>
                        <div><dt>IP</dt><dd class="admin-muted">{{ $topup->ip_address ?? '—' }}</dd></div>
                    </dl>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.admin>
