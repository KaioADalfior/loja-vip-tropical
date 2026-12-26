@php
    $describedBy = fn (string $f, bool $hint = false) => trim(($errors->has($f) ? $f.'-erro ' : '').($hint ? $f.'-dica' : ''));
@endphp
<x-layouts.store title="Finalizar pedido">
    <section class="section section--tight checkout">
        <div class="container">
            <nav class="breadcrumb" aria-label="Você está em">
                <a href="{{ route('home') }}">Início</a>
                <x-icon name="chevron-right" />
                <a href="{{ route('cart.show') }}">Carrinho</a>
                <x-icon name="chevron-right" />
                <span aria-current="page">Finalizar pedido</span>
            </nav>

            <h1 class="block-title checkout__title">Finalizar pedido</h1>

            <form method="POST" action="{{ route('checkout.store') }}" class="checkout__layout" novalidate data-checkout-form>
                @csrf
                {{-- Armadilha para robôs: invisível e fora da navegação por teclado. --}}
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Não preencha este campo</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <div class="panel checkout-form">
                    <h2 class="panel__title"><x-icon name="user" /> Seus dados</h2>
                    <p class="checkout-form__intro">Usamos estes dados para identificar você e entregar os itens ao personagem certo.</p>

                    @if ($errors->any())
                        <p class="form-alert" role="alert"><x-icon name="circle-alert" /> Confira os campos destacados.</p>
                    @endif

                    <div class="form-grid">
                        <x-store.form-field name="customer_name" label="Nome completo" icon="user" class="form-grid__full">
                            <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="120"
                                   autocomplete="name" aria-describedby="{{ $describedBy('customer_name') }}" @error('customer_name') aria-invalid="true" @enderror>
                        </x-store.form-field>

                        <x-store.form-field name="customer_cpf" label="CPF" icon="id-card">
                            <input type="text" id="customer_cpf" name="customer_cpf" value="{{ old('customer_cpf') ? \App\Support\Cpf::format(old('customer_cpf')) : '' }}" required
                                   inputmode="numeric" maxlength="14" placeholder="000.000.000-00" autocomplete="off" data-mask="cpf"
                                   aria-describedby="{{ $describedBy('customer_cpf') }}" @error('customer_cpf') aria-invalid="true" @enderror>
                        </x-store.form-field>

                        <x-store.form-field name="discord_id" label="ID do Discord" icon="discord" hint="São 17 a 20 números, não é o seu nome de usuário.">
                            <input type="text" id="discord_id" name="discord_id" value="{{ old('discord_id') }}" required
                                   inputmode="numeric" maxlength="20" placeholder="Ex.: 123456789012345678" autocomplete="off" data-mask="digits"
                                   aria-describedby="{{ $describedBy('discord_id', true) }}" @error('discord_id') aria-invalid="true" @enderror>
                        </x-store.form-field>

                        <details class="discord-help form-grid__full">
                            <summary><x-icon name="info" /> Como encontrar meu ID do Discord</summary>
                            <ol>
                                <li>No Discord, abra <strong>Configurações de usuário → Avançado</strong> e ative o <strong>Modo desenvolvedor</strong>.</li>
                                <li>Clique com o botão direito (ou segure, no celular) no seu nome e escolha <strong>Copiar ID do usuário</strong>.</li>
                                <li>Cole o número no campo acima.</li>
                            </ol>
                        </details>

                        <x-store.form-field name="character_id" label="ID do personagem" icon="key-round" optional hint="O ID/passaporte que aparece na cidade.">
                            <input type="text" id="character_id" name="character_id" value="{{ old('character_id') }}" maxlength="20" autocomplete="off"
                                   aria-describedby="{{ $describedBy('character_id', true) }}" @error('character_id') aria-invalid="true" @enderror>
                        </x-store.form-field>

                        <x-store.form-field name="customer_phone" label="WhatsApp" icon="phone" optional>
                            <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone') ? \App\Support\Mask::formatPhone(old('customer_phone')) : '' }}"
                                   inputmode="tel" maxlength="15" placeholder="(11) 98765-4321" autocomplete="tel-national" data-mask="phone"
                                   aria-describedby="{{ $describedBy('customer_phone') }}" @error('customer_phone') aria-invalid="true" @enderror>
                        </x-store.form-field>

                        <x-store.form-field name="customer_email" label="E-mail" icon="mail" class="form-grid__full" hint="Exigido pelo Mercado Pago para gerar o Pix.">
                            <input type="email" id="customer_email" name="customer_email" value="{{ old('customer_email') }}" required maxlength="160" autocomplete="email"
                                   aria-describedby="{{ $describedBy('customer_email', true) }}" @error('customer_email') aria-invalid="true" @enderror>
                        </x-store.form-field>
                    </div>

                    <div class="privacy-box">
                        <x-icon name="lock" />
                        <p>
                            Seu CPF, e-mail e WhatsApp são guardados <strong>criptografados</strong> e só a administração da loja tem acesso.
                            No canal da equipe no Discord eles aparecem mascarados (ex.: ***.456.789-**).
                            @if ($store->paymentsEnabled())
                                Para gerar o Pix, nome, e-mail e CPF são enviados ao Mercado Pago, que processa o pagamento.
                            @endif
                            <a href="{{ route('info') }}#privacidade">Política de privacidade</a>
                        </p>
                    </div>
                </div>

                <aside class="panel order-summary" aria-label="Resumo do pedido">
                    <h2 class="panel__title"><x-icon name="file-text" /> Resumo do pedido</h2>
                    <ul class="order-summary__items">
                        @foreach ($cart->lines() as $line)
                            <li>
                                <span><strong>{{ $line->quantity }}×</strong> {{ $line->product->name }}</span>
                                <span>{{ $line->formattedTotal() }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="order-summary__rows">
                        <div class="order-summary__total"><dt>Total</dt><dd>{{ $cart->formattedTotal() }}</dd></div>
                    </dl>

                    @if ($store->paymentsEnabled())
                        <p class="notice">
                            <x-icon name="pix" />
                            <span><strong>Pagamento via Pix.</strong> Na próxima tela aparecem o QR Code e o “copia e cola”. A confirmação é automática.</span>
                        </p>
                    @else
                        <p class="notice">
                            <x-icon name="clock-3" />
                            <span><strong>Pagamento online em breve.</strong> Seu pedido será registrado como “Aguardando pagamento” e nenhum valor é cobrado agora.</span>
                        </p>
                    @endif

                    <div @class(['consent', 'has-error' => $errors->has('consent')])>
                        <label>
                            <input type="checkbox" name="consent" value="1" @checked(old('consent')) required @error('consent') aria-invalid="true" aria-describedby="consent-erro" @enderror>
                            <span>Concordo com o uso dos meus dados para registrar este pedido e entregar os itens no servidor, conforme a <a href="{{ route('info') }}#privacidade">política de privacidade</a>.</span>
                        </label>
                        @error('consent')
                            <p class="form-field__error" id="consent-erro"><x-icon name="circle-alert" /> {{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="shop-btn shop-btn--primary shop-btn--lg shop-btn--block" data-submit>
                        <x-icon name="check" /> {{ $store->paymentsEnabled() ? 'Ir para o pagamento' : 'Registrar pedido' }}
                    </button>
                    <a href="{{ route('cart.show') }}" class="shop-btn shop-btn--ghost shop-btn--block"><x-icon name="arrow-left" /> Voltar ao carrinho</a>
                    <p class="order-summary__terms">Ao continuar, você concorda com os <a href="{{ route('info') }}#termos">Termos de Compra</a>.</p>
                </aside>
            </form>
        </div>
    </section>
</x-layouts.store>
