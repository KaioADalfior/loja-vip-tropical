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

        {{-- Cupom: formulários próprios (o Enter no campo do cupom aplica o cupom, e não paga).
             Os dados já digitados vão junto (data-carry-from) para não se perderem. --}}
        <form method="POST" action="{{ route('checkout.coupon.apply') }}" id="coupon-apply-form" data-carry-from="checkout-form" class="hidden">@csrf</form>
        <form method="POST" action="{{ route('checkout.coupon.remove') }}" id="coupon-remove-form" data-carry-from="checkout-form" class="hidden">@csrf</form>

        <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form" class="grid gap-6 lg:grid-cols-[1fr_380px] lg:items-start" novalidate data-submit-once>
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

                    <x-store.form-field name="character_id" label="ID do personagem" icon="key-round" :optional="! ($needsCharacter ?? false)" :hint="($needsCharacter ?? false) ? 'Seu passaporte na cidade (só números). Os itens são entregues nele automaticamente.' : 'O ID/passaporte que aparece na cidade.'">
                        <input type="text" id="character_id" name="character_id" value="{{ old('character_id', $customer->character_id) }}" maxlength="20" autocomplete="off" class="input pl-11" @if ($needsCharacter ?? false) required inputmode="numeric" @endif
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

                <div class="mt-3 rounded-2xl border border-dashed border-sand-300 p-4" id="cupom">
                    @if ($coupon)
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex min-w-0 items-center gap-2.5 text-sm">
                                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-palm-50 text-palm-700"><x-icon name="ticket" class="size-[18px]" /></span>
                                <span class="min-w-0">
                                    <strong class="block truncate font-mono font-bold tracking-wide text-ink-900">{{ $coupon->code }}</strong>
                                    <span class="block text-xs font-semibold text-palm-700">{{ $coupon->percent }}% de desconto</span>
                                </span>
                            </span>
                            <button type="submit" form="coupon-remove-form" class="text-sm font-semibold text-ink-500 underline underline-offset-2 hover:text-red-700">Remover</button>
                        </div>
                        @if (session('coupon_applied'))
                            <p class="mt-2 text-xs font-medium text-palm-700" role="status">{{ session('coupon_applied') }}</p>
                        @endif
                    @else
                        <label for="coupon" class="flex items-center gap-2 text-sm font-semibold text-ink-900"><x-icon name="ticket" class="size-4 text-ink-500" /> Cupom de desconto</label>
                        <div class="mt-2 flex gap-2">
                            <input type="text" id="coupon" name="coupon" form="coupon-apply-form" value="{{ old('coupon') }}" maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false"
                                   placeholder="Ex.: TROPICAL10" class="input min-w-0 font-mono uppercase placeholder:normal-case placeholder:font-sans"
                                   @if ($errors->coupon->has('coupon')) aria-invalid="true" aria-describedby="coupon-erro" @endif>
                            <x-ui.button type="submit" variant="secondary" form="coupon-apply-form">Aplicar</x-ui.button>
                        </div>
                        @if ($errors->coupon->has('coupon'))
                            <p class="field-error" id="coupon-erro" role="alert"><x-icon name="circle-alert" class="size-3.5" /> {{ $errors->coupon->first('coupon') }}</p>
                        @elseif ($couponError)
                            <p class="mt-2 flex items-start gap-1.5 text-xs font-medium text-bark-600" role="status"><x-icon name="circle-alert" class="mt-px size-3.5 shrink-0" /> {{ $couponError }}</p>
                        @endif
                    @endif
                </div>

                <dl class="mt-4 space-y-1.5 text-sm">
                    @if ($discount > 0)
                        <div class="flex justify-between"><dt class="text-ink-600">Subtotal</dt><dd class="font-semibold text-ink-900">{{ \App\Support\Points::format($subtotal) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-palm-700">Desconto ({{ $coupon->percent }}%)</dt><dd class="font-semibold text-palm-700" data-discount>− {{ \App\Support\Points::format($discount) }}</dd></div>
                    @endif
                    <div @class(['flex items-baseline justify-between', 'border-t border-sand-200 pt-3' => $discount > 0])>
                        <dt class="font-semibold text-ink-900">Total</dt><dd class="text-2xl font-extrabold tracking-tight text-ink-950" data-total>{{ \App\Support\Points::format($total) }}</dd>
                    </div>
                </dl>

                <dl class="mt-4 space-y-2 rounded-2xl bg-sand-100 p-4 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-600">Seus Tropical Points</dt><dd class="font-semibold text-ink-900" data-balance>{{ $customer->formattedBalance() }}</dd></div>
                    @if ($missing === 0)
                        <div class="flex justify-between"><dt class="text-ink-600">Saldo depois do pedido</dt><dd class="font-semibold text-palm-700">{{ \App\Support\Points::format($customer->balance_cents - $total) }}</dd></div>
                    @else
                        <div class="flex justify-between"><dt class="font-semibold text-red-700">Faltam</dt><dd class="font-bold text-red-700" data-missing>{{ \App\Support\Points::format($missing) }}</dd></div>
                    @endif
                </dl>

                @if ($missing > 0)
                    <p class="mt-4 flex gap-3 rounded-2xl bg-ocean-50 p-4 text-sm leading-6 text-ocean-800">
                        <x-icon name="coins" class="mt-0.5 size-[18px]" />
                        <span><strong>Tropical Points insuficientes.</strong> Faltam {{ \App\Support\Points::format($missing) }}. Faça uma doação para ganhar mais (R$ 1 = 1 TPP). Seu carrinho fica guardado.</span>
                    </p>
                    <x-ui.button :href="route('topups.index')" size="lg" block icon="heart" class="mt-4">Doar e ganhar TPP</x-ui.button>
                @else
                    <p class="mt-4 flex gap-3 rounded-2xl bg-palm-50 p-4 text-sm leading-6 text-palm-700">
                        <x-icon name="coins" class="mt-0.5 size-[18px]" />
                        <span><strong>Pago com Tropical Points.</strong> Os TPP saem da sua conta na hora e o pedido já fica como <strong>Pago</strong>.</span>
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
                    <x-ui.button type="submit" size="lg" block icon="check" class="mt-6">{{ $total > 0 ? 'Pagar '.\App\Support\Points::format($total) : 'Confirmar pedido' }}</x-ui.button>
                @endif
                <x-ui.button :href="route('cart.show')" variant="secondary" block icon="arrow-left" class="mt-3">Voltar ao carrinho</x-ui.button>
                <p class="mt-4 text-center text-xs text-ink-500">Ao continuar, você concorda com os <a href="{{ route('info') }}#termos" class="font-semibold text-ocean-700 underline underline-offset-2">Termos de Compra</a>.</p>
            </aside>
        </form>
    </div>
</x-layouts.store>
