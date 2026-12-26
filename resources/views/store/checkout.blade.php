@php
    $describedBy = fn (string $f, bool $hint = false) => trim(($errors->has($f) ? $f.'-erro ' : '').($hint ? $f.'-dica' : ''));
@endphp
<x-layouts.store title="Finalizar pedido">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <nav class="flex items-center gap-1.5 py-6 text-sm text-ink-500" aria-label="Você está em">
            <a href="{{ route('home') }}" class="hover:text-ink-900">Início</a>
            <x-icon name="chevron-right" class="size-4 text-ink-300" />
            <a href="{{ route('cart.show') }}" class="hover:text-ink-900">Carrinho</a>
            <x-icon name="chevron-right" class="size-4 text-ink-300" />
            <span class="font-medium text-ink-900" aria-current="page">Finalizar pedido</span>
        </nav>
        <h1 class="mb-8 text-3xl font-extrabold tracking-tight text-ink-950">Finalizar pedido</h1>

        <form method="POST" action="{{ route('checkout.store') }}" class="grid gap-6 lg:grid-cols-[1fr_380px] lg:items-start" novalidate data-submit-once>
            @csrf
            {{-- Armadilha para robôs: invisível e fora da navegação por teclado. --}}
            <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
                <label for="website">Não preencha este campo</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <section class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="dados-title">
                <h2 id="dados-title" class="text-lg font-extrabold tracking-tight text-ink-950">Seus dados</h2>
                <p class="mt-1 text-sm text-ink-500">Usamos estes dados para identificar você e entregar os itens ao personagem certo. Eles ficam salvos na sua conta para as próximas compras.</p>

                @if ($errors->any())
                    <p class="mt-5 flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert"><x-icon name="circle-alert" class="size-[18px]" /> Confira os campos destacados.</p>
                @endif

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <x-store.form-field name="customer_name" label="Nome completo" icon="user" class="sm:col-span-2">
                        <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $customer->name) }}" required maxlength="120" class="input pl-11"
                               autocomplete="name" aria-describedby="{{ $describedBy('customer_name') }}" @error('customer_name') aria-invalid="true" @enderror>
                    </x-store.form-field>

                    <x-store.form-field name="customer_cpf" label="CPF" icon="id-card">
                        <input type="text" id="customer_cpf" name="customer_cpf" value="{{ old('customer_cpf', $customer->cpf) ? \App\Support\Cpf::format(old('customer_cpf', $customer->cpf)) : '' }}" required class="input pl-11"
                               inputmode="numeric" maxlength="14" placeholder="000.000.000-00" autocomplete="off" data-mask="cpf"
                               aria-describedby="{{ $describedBy('customer_cpf') }}" @error('customer_cpf') aria-invalid="true" @enderror>
                    </x-store.form-field>

                    <div class="flex items-center gap-3 rounded-xl bg-ocean-50 px-4 py-3 text-sm sm:col-span-1">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-[#5865F2] text-white"><x-icon name="discord" class="size-[18px]" /></span>
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-ink-500">Conta do Discord</span>
                            <span class="block truncate font-semibold text-ink-900">{{ $customer->displayName() }}</span>
                            <span class="block font-mono text-xs text-ink-500">{{ $customer->discord_id }}</span>
                        </span>
                    </div>

                    <x-store.form-field name="character_id" label="ID do personagem" icon="key-round" optional hint="O ID/passaporte que aparece na cidade.">
                        <input type="text" id="character_id" name="character_id" value="{{ old('character_id', $customer->character_id) }}" maxlength="20" autocomplete="off" class="input pl-11"
                               aria-describedby="{{ $describedBy('character_id', true) }}" @error('character_id') aria-invalid="true" @enderror>
                    </x-store.form-field>

                    <x-store.form-field name="customer_phone" label="WhatsApp" icon="phone" optional>
                        <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone', $customer->phone) ? \App\Support\Mask::formatPhone(old('customer_phone', $customer->phone)) : '' }}" class="input pl-11"
                               inputmode="tel" maxlength="15" placeholder="(11) 98765-4321" autocomplete="tel-national" data-mask="phone"
                               aria-describedby="{{ $describedBy('customer_phone') }}" @error('customer_phone') aria-invalid="true" @enderror>
                    </x-store.form-field>

                    <x-store.form-field name="customer_email" label="E-mail" icon="mail" class="sm:col-span-2" hint="Para falarmos com você sobre o pedido.">
                        <input type="email" id="customer_email" name="customer_email" value="{{ old('customer_email', $customer->email) }}" required maxlength="160" autocomplete="email" class="input pl-11"
                               aria-describedby="{{ $describedBy('customer_email', true) }}" @error('customer_email') aria-invalid="true" @enderror>
                    </x-store.form-field>
                </div>

                <div class="mt-6 flex gap-3 rounded-2xl bg-sand-100 p-4 text-sm leading-6 text-bark-600">
                    <x-icon name="lock" class="mt-0.5 size-[18px]" />
                    <p>
                        Seu CPF, e-mail e WhatsApp são guardados <strong>criptografados</strong> e só a administração da loja tem acesso.
                        No canal da equipe no Discord eles aparecem mascarados (ex.: ***.456.789-**).
                        <a href="{{ route('info') }}#privacidade" class="font-semibold underline underline-offset-2">Política de privacidade</a>
                    </p>
                </div>
            </section>

            <aside class="rounded-3xl border border-sand-200 bg-white p-6 lg:sticky lg:top-24" aria-label="Resumo do pedido">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-950">Resumo do pedido</h2>
                <ul class="mt-4 divide-y divide-sand-200 text-sm">
                    @foreach ($cart->lines() as $line)
                        <li class="flex justify-between gap-3 py-2.5">
                            <span><strong class="font-semibold">{{ $line->quantity }}×</strong> {{ $line->product->name }}</span>
                            <span class="font-semibold">{{ $line->formattedTotal() }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-2 flex items-baseline justify-between border-t border-sand-200 pt-4">
                    <span class="font-semibold">Total</span><span class="text-2xl font-extrabold tracking-tight text-ink-950">{{ $cart->formattedTotal() }}</span>
                </div>

                <dl class="mt-4 space-y-2 rounded-2xl bg-sand-100 p-4 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-600">Seus créditos</dt><dd class="font-semibold text-ink-900" data-balance>{{ $customer->formattedBalance() }}</dd></div>
                    @if ($missing === 0)
                        <div class="flex justify-between"><dt class="text-ink-600">Saldo depois da compra</dt><dd class="font-semibold text-palm-700">{{ \App\Support\Money::brl($customer->balance_cents - $cart->totalCents()) }}</dd></div>
                    @else
                        <div class="flex justify-between"><dt class="font-semibold text-red-700">Faltam</dt><dd class="font-bold text-red-700" data-missing>{{ \App\Support\Money::brl($missing) }}</dd></div>
                    @endif
                </dl>

                @if ($missing > 0)
                    <p class="mt-4 flex gap-3 rounded-2xl bg-ocean-50 p-4 text-sm leading-6 text-ocean-800">
                        <x-icon name="wallet" class="mt-0.5 size-[18px]" />
                        <span><strong>Créditos insuficientes.</strong> Carregue pelo menos {{ \App\Support\Money::brl($missing) }} para concluir. Seu carrinho fica guardado.</span>
                    </p>
                    <x-ui.button :href="route('topups.index')" size="lg" block icon="plus" class="mt-4">Carregar créditos</x-ui.button>
                @else
                    <p class="mt-4 flex gap-3 rounded-2xl bg-palm-50 p-4 text-sm leading-6 text-palm-700">
                        <x-icon name="wallet" class="mt-0.5 size-[18px]" />
                        <span><strong>Pago com seus créditos.</strong> O valor sai do saldo na hora e o pedido já fica como <strong>Pago</strong>.</span>
                    </p>
                @endif

                <div class="mt-5">
                    <label class="flex gap-3 text-sm leading-6 text-ink-700">
                        <input type="checkbox" name="consent" value="1" @checked(old('consent')) required class="mt-1 size-4 shrink-0 rounded border-sand-400 accent-ocean-600"
                               @error('consent') aria-invalid="true" aria-describedby="consent-erro" @enderror>
                        <span>Concordo com o uso dos meus dados para registrar esta compra e entregar os itens no servidor, conforme a <a href="{{ route('info') }}#privacidade" class="font-semibold text-ocean-700 underline underline-offset-2">política de privacidade</a>.</span>
                    </label>
                    @error('consent')
                        <p class="field-error" id="consent-erro"><x-icon name="circle-alert" class="size-3.5" /> {{ $message }}</p>
                    @enderror
                </div>

                @if ($missing === 0)
                    <x-ui.button type="submit" size="lg" block icon="check" class="mt-6">Pagar {{ $cart->formattedTotal() }} com créditos</x-ui.button>
                @endif
                <x-ui.button :href="route('cart.show')" variant="secondary" block icon="arrow-left" class="mt-3">Voltar ao carrinho</x-ui.button>
                <p class="mt-4 text-center text-xs text-ink-500">Ao continuar, você concorda com os <a href="{{ route('info') }}#termos" class="font-semibold text-ocean-700 underline underline-offset-2">Termos de Compra</a>.</p>
            </aside>
        </form>
    </div>
</x-layouts.store>
