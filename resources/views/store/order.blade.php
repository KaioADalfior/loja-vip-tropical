<x-layouts.store :title="'Pedido '.$order->code">
    <section class="section section--tight checkout">
        <div class="container order-done">
            <div class="panel order-done__head">
                <span @class(['order-done__icon', 'is-paid' => $order->isPaid()])><x-icon :name="$order->isPaid() ? 'circle-check' : 'clock-3'" /></span>
                <div>
                    <p class="eyebrow">Pedido {{ $order->code }}</p>
                    <h1 class="order-done__title">{{ $order->isPaid() ? 'Pagamento confirmado!' : 'Pedido registrado, '.$order->firstName().'!' }}</h1>
                    <p class="order-done__text">
                        @if ($order->isPaid())
                            A equipe foi avisada e vai liberar seus itens no servidor.
                        @elseif ($order->status === \App\Models\Order::STATUS_CANCELED)
                            Este pedido foi cancelado. Em caso de dúvida, fale com a equipe no Discord.
                        @elseif ($paymentsEnabled)
                            Pague com Pix para concluir. A confirmação é automática: esta página atualiza sozinha assim que o pagamento cair.
                        @else
                            Guarde o código <strong>{{ $order->code }}</strong>. O pagamento online ainda não está disponível nesta loja;
                            quando for liberado, você poderá concluir a compra. Nenhum valor foi cobrado.
                        @endif
                    </p>
                </div>
                <span @class(['status-chip', 'status-chip--'.$order->status])>{{ $order->statusLabel() }}</span>
            </div>

            @if ($paymentsEnabled && $order->isPending())
                <section class="panel pix-box" aria-labelledby="pix-title"
                         data-order-status="{{ route('orders.status', $order->code) }}" data-current-status="{{ $order->status }}">
                    @if ($order->hasActivePix())
                        <div class="pix-box__qr">
                            @if ($order->pix_qr_image)
                                <img src="data:image/png;base64,{{ $order->pix_qr_image }}" alt="QR Code Pix do pedido {{ $order->code }}" width="220" height="220">
                            @else
                                <span class="pix-box__qr-missing"><x-icon name="qr-code" /> Use o código “copia e cola”</span>
                            @endif
                        </div>
                        <div class="pix-box__info">
                            <h2 id="pix-title" class="panel__title"><x-icon name="pix" /> Pague com Pix</h2>
                            <p class="pix-box__amount">{{ $order->formattedTotal() }}</p>
                            <ol class="pix-box__steps">
                                <li>Abra o app do seu banco e escolha <strong>Pix → Ler QR Code</strong> ou <strong>Pix Copia e Cola</strong>.</li>
                                <li>Confira o valor e o recebedor e confirme o pagamento.</li>
                                <li>Pronto: esta página muda para <strong>Pago</strong> sozinha.</li>
                            </ol>
                            <label for="pix-code" class="form-field__label">Pix Copia e Cola</label>
                            <div class="pix-box__copy">
                                <input type="text" id="pix-code" value="{{ $order->pix_qr_code }}" readonly spellcheck="false">
                                <button type="button" class="shop-btn shop-btn--primary" data-copy-text="#pix-code">
                                    <x-icon name="copy" /> <span data-copy-label>Copiar</span>
                                </button>
                            </div>
                            <p class="pix-box__expires" data-expires-at="{{ $order->pix_expires_at->toIso8601String() }}">
                                <x-icon name="clock-3" /> Válido até {{ $order->pix_expires_at->timezone(config('app.timezone'))->format('H:i') }}
                                <span data-countdown></span>
                            </p>
                            <p class="pix-box__waiting" role="status" aria-live="polite"><span class="pix-box__dot" aria-hidden="true"></span> Aguardando pagamento…</p>
                        </div>
                    @else
                        <div class="pix-box__info">
                            <h2 id="pix-title" class="panel__title"><x-icon name="pix" /> Pagamento via Pix</h2>
                            <p class="order-done__text">{{ $order->payment_error ?? 'O Pix deste pedido não está disponível no momento.' }}</p>
                            <form method="POST" action="{{ route('orders.pix', $order->code) }}">
                                @csrf
                                <button type="submit" class="shop-btn shop-btn--primary shop-btn--lg"><x-icon name="qr-code" /> Gerar Pix novamente</button>
                            </form>
                        </div>
                    @endif
                </section>
            @endif

            <div class="checkout__layout">
                <div class="panel order-detail">
                    <h2 class="panel__title"><x-icon name="package" /> Itens</h2>
                    <ul class="order-summary__items">
                        @foreach ($order->items as $item)
                            <li>
                                <span><strong>{{ $item->quantity }}×</strong> {{ $item->product_name }} <small>{{ $item->category_name }}</small></span>
                                <span>{{ $item->formattedTotal() }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="order-summary__rows">
                        <div class="order-summary__total"><dt>Total</dt><dd>{{ $order->formattedTotal() }}</dd></div>
                    </dl>
                </div>

                <aside class="panel order-detail">
                    <h2 class="panel__title"><x-icon name="user" /> Seus dados</h2>
                    <dl class="spec-list">
                        <div><dt>Nome</dt><dd>{{ $order->customer_name }}</dd></div>
                        <div><dt>CPF</dt><dd>{{ $order->maskedCpf() }}</dd></div>
                        <div><dt>ID do Discord</dt><dd>{{ $order->discord_id }}</dd></div>
                        @if ($order->character_id)<div><dt>ID do personagem</dt><dd>{{ $order->character_id }}</dd></div>@endif
                        @if ($order->maskedEmail())<div><dt>E-mail</dt><dd>{{ $order->maskedEmail() }}</dd></div>@endif
                        @if ($order->maskedPhone())<div><dt>WhatsApp</dt><dd>{{ $order->maskedPhone() }}</dd></div>@endif
                    </dl>
                    @if ($store->discordUrl())
                        <a href="{{ $store->discordUrl() }}" class="shop-btn shop-btn--ghost shop-btn--block" target="_blank" rel="noopener noreferrer"><x-icon name="discord" /> Falar com a equipe</a>
                    @endif
                    <a href="{{ route('products.index') }}" class="shop-btn shop-btn--primary shop-btn--block"><x-icon name="store" /> Voltar à loja</a>
                </aside>
            </div>
        </div>
    </section>
</x-layouts.store>
