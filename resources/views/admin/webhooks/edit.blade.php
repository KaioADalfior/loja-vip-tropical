@php use App\Models\DiscordWebhook; @endphp
<x-layouts.admin title="Webhooks">
    <x-admin.page-header title="Webhooks do Discord" subtitle="Canais para acompanhar os pedidos e as recargas dos jogadores. Acesso exclusivo do Dono." />

    @unless (config('services.discord.enabled'))
        <p class="admin-alert admin-alert--warning"><x-icon name="triangle-alert" /> <span>O envio ao Discord está desativado no servidor (DISCORD_LOGS_ENABLED=false no .env).</span></p>
    @endunless

    <form method="POST" action="{{ route('admin.webhooks.update') }}" class="admin-form admin-form--split" autocomplete="off">
        @csrf @method('PUT')

        <div class="admin-form__main">
            @foreach (DiscordWebhook::EVENTS as $event => [$label, $description])
                <section class="admin-card admin-card--webhook webhook-{{ $event }}">
                    <div class="admin-webhook__head">
                        <h2 class="admin-card__title"><x-icon name="webhook" /> {{ $label }}</h2>
                        @if ($masked[$event])
                            <span class="admin-badge discord-sent">Configurado</span>
                        @else
                            <span class="admin-badge discord-skipped">Não configurado</span>
                        @endif
                    </div>
                    <p class="admin-card__text">{{ $description }}</p>

                    @if ($masked[$event])
                        <p class="admin-webhook__current">
                            <x-icon name="lock" /> <code>{{ $masked[$event] }}</code>
                        </p>
                    @endif

                    <x-admin.field :name="'url_'.$event" :label="$masked[$event] ? 'Substituir por outro webhook' : 'URL do webhook'"
                                   hint="No canal do Discord: Editar canal → Integrações → Webhooks → Novo webhook → Copiar URL.">
                        <div class="field admin-secret" data-secret>
                            <x-icon name="webhook" class="field__icon" />
                            <input type="password" id="url_{{ $event }}" name="url_{{ $event }}" maxlength="255" spellcheck="false"
                                   placeholder="https://discord.com/api/webhooks/…" autocomplete="new-password">
                            <button type="button" class="admin-secret__toggle" data-secret-toggle aria-label="Mostrar ou ocultar URL"><x-icon name="eye" /></button>
                        </div>
                    </x-admin.field>

                    <div class="admin-webhook__actions">
                        @if ($masked[$event])
                            <label class="admin-check">
                                <input type="checkbox" name="remove_{{ $event }}" value="1"> Remover este webhook
                            </label>
                            <button type="submit" form="test-{{ $event }}" class="admin-link-btn"><x-icon name="zap" /> Enviar mensagem de teste</button>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="info" /> Como funciona</h2>
                <ul class="admin-steps">
                    <li><strong>Pedido realizado:</strong> o jogador finalizou o pedido. Ainda não pagou.</li>
                    <li><strong>Pedido cancelado:</strong> o pedido foi cancelado no painel.</li>
                    <li><strong>Pedido pago:</strong> o pagamento foi confirmado. Hora de liberar os itens.</li>
                </ul>
                <p class="admin-card__text">Cada mensagem traz código do pedido, jogador, Discord, itens e total. CPF, e-mail e WhatsApp vão mascarados.</p>
                <p class="admin-card__text">Pode usar o mesmo canal para os três, se preferir.</p>
            </section>
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="shield-check" /> Segurança</h2>
                <p class="admin-card__text">As URLs ficam criptografadas no banco e nunca aparecem no site, na API nem nos logs. Deixe o campo em branco para manter o webhook atual.</p>
            </section>
            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">Salvar webhooks</x-ui.button>
            </div>
        </aside>
    </form>

    @foreach (array_keys(DiscordWebhook::EVENTS) as $event)
        <form method="POST" action="{{ route('admin.webhooks.test', $event) }}" id="test-{{ $event }}" hidden>@csrf</form>
    @endforeach
</x-layouts.admin>
