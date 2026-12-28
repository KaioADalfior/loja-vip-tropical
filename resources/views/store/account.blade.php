@php
    $describedBy = fn (string $f, bool $hint = false) => trim(($errors->has($f) ? $f.'-erro ' : '').($hint ? $f.'-dica' : ''));
@endphp
<x-layouts.store title="Minha conta">
    <div class="mx-auto max-w-6xl space-y-6 px-4 py-10 sm:px-6">
        {{-- Conta + saldo --}}
        <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
            <section class="flex flex-col gap-5 rounded-3xl border border-sand-200 bg-white p-6 sm:flex-row sm:items-center sm:p-8">
                <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-ocean-50 text-2xl font-extrabold text-ocean-700">
                    @if ($customer->avatarUrl())
                        <img src="{{ $customer->avatarUrl() }}" alt="" width="64" height="64" class="size-full object-cover" referrerpolicy="no-referrer">
                    @else
                        {{ mb_strtoupper(mb_substr($customer->displayName(), 0, 1)) }}
                    @endif
                </span>
                <div class="min-w-0 flex-1">
                    <p class="eyebrow">Minha conta</p>
                    <h1 class="mt-1 truncate text-2xl font-extrabold tracking-tight text-ink-950 sm:text-3xl">Olá, {{ $customer->firstName() }}!</h1>
                    <p class="mt-1 flex flex-wrap items-center gap-x-2 text-sm text-ink-500">
                        <x-icon name="discord" class="size-4 text-[#5865F2]" /> {{ '@'.$customer->discord_username }} · <span class="font-mono text-xs">{{ $customer->discord_id }}</span>
                    </p>
                </div>
                <form method="POST" action="{{ route('auth.logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" size="sm" icon="log-out">Sair</x-ui.button>
                </form>
            </section>

            <section class="rounded-3xl bg-ink-900 p-6 text-white sm:p-8" aria-labelledby="saldo-title">
                <p id="saldo-title" class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-ink-300"><x-icon name="coins" class="size-4" /> Seus Tropical Points</p>
                <p class="mt-2 text-4xl font-extrabold tracking-tight" data-balance>{{ $customer->formattedBalance() }}</p>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <a href="{{ route('topups.index') }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-ocean-500 text-sm font-semibold text-white hover:bg-ocean-400"><x-icon name="heart" class="size-4" /> Doar</a>
                    <a href="{{ route('products.index') }}" class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-white/10 text-sm font-semibold text-white hover:bg-white/20"><x-icon name="store" class="size-4" /> Ver itens</a>
                </div>
            </section>
        </div>

        @unless ($customer->hasCompleteProfile())
            <p class="flex gap-3 rounded-2xl bg-ocean-50 p-4 text-sm leading-6 text-ocean-800">
                <x-icon name="info" class="mt-0.5 size-[18px]" />
                <span>Complete <a href="#dados" class="font-semibold underline underline-offset-2">seus dados</a> (nome, CPF e e-mail) para comprar mais rápido.</span>
            </p>
        @endunless

        <div class="grid gap-6 lg:grid-cols-[1fr_360px] lg:items-start">
            <div class="space-y-6">
                {{-- Extrato --}}
                <section class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="extrato-title" id="extrato">
                    <h2 id="extrato-title" class="text-lg font-extrabold tracking-tight text-ink-950">Extrato de Tropical Points</h2>
                    @if ($transactions->isEmpty())
                        <p class="mt-4 text-sm text-ink-500">Nenhuma movimentação ainda. <a href="{{ route('topups.index') }}" class="font-semibold text-ocean-700 underline underline-offset-2">Faça uma doação</a> para ganhar seus primeiros TPP.</p>
                    @else
                        <ul class="mt-4 divide-y divide-sand-200 text-sm">
                            @foreach ($transactions as $entry)
                                <li class="flex items-center gap-3 py-3" wire:key="tx-{{ $entry->id }}">
                                    <span @class(['grid size-9 shrink-0 place-items-center rounded-xl', 'bg-palm-50 text-palm-600' => $entry->amount_cents > 0, 'bg-sand-100 text-ink-600' => $entry->amount_cents < 0])>
                                        <x-icon :name="match ($entry->type) { 'purchase' => 'shopping-bag', 'bonus' => 'gift', 'refund' => 'refresh-cw', 'adjustment' => 'sliders-horizontal', default => 'heart' }" class="size-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold text-ink-900">{{ $entry->description }}</span>
                                        <span class="block text-xs text-ink-500">{{ $entry->typeLabel() }} · {{ $entry->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                    </span>
                                    <span class="text-right">
                                        <span @class(['block font-bold', 'text-palm-700' => $entry->amount_cents > 0, 'text-ink-900' => $entry->amount_cents < 0])>{{ $entry->formattedAmount() }}</span>
                                        <span class="block text-xs text-ink-500">Saldo {{ \App\Support\Points::format($entry->balance_after_cents) }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-4">{{ $transactions->fragment('extrato')->links('components.ui.pagination') }}</div>
                    @endif
                </section>

                {{-- Pedidos --}}
                <section class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="pedidos-title" id="pedidos">
                    <h2 id="pedidos-title" class="text-lg font-extrabold tracking-tight text-ink-950">Meus pedidos</h2>
                    @if ($orders->isEmpty())
                        <p class="mt-4 text-sm text-ink-500">Você ainda não fez pedidos.</p>
                    @else
                        <ul class="mt-4 divide-y divide-sand-200 text-sm">
                            @foreach ($orders as $order)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <span>
                                        <a href="{{ route('orders.show', $order->code) }}" class="font-mono font-semibold text-ocean-700 hover:underline">{{ $order->code }}</a>
                                        <span class="block text-xs text-ink-500">{{ $order->items_count }} {{ $order->items_count === 1 ? 'item' : 'itens' }} · {{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                    </span>
                                    <span class="flex items-center gap-3">
                                        <span class="font-semibold text-ink-900">{{ $order->formattedTotal() }}</span>
                                        <x-ui.badge :color="match ($order->status) { 'paid' => 'palm', 'canceled' => 'red', 'refunded' => 'ocean', default => 'sand' }">{{ $order->statusLabel() }}</x-ui.badge>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Doações --}}
                <section class="rounded-3xl border border-sand-200 bg-white p-6 sm:p-8" aria-labelledby="doacoes-title" id="doacoes">
                    <h2 id="doacoes-title" class="text-lg font-extrabold tracking-tight text-ink-950">Minhas doações</h2>
                    @if ($topups->isEmpty())
                        <p class="mt-4 text-sm text-ink-500">Nenhuma doação ainda.</p>
                    @else
                        <ul class="mt-4 divide-y divide-sand-200 text-sm">
                            @foreach ($topups as $topup)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <span>
                                        <a href="{{ route('topups.show', $topup->code) }}" class="font-mono font-semibold text-ocean-700 hover:underline">{{ $topup->code }}</a>
                                        <span class="block text-xs text-ink-500">{{ $topup->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if ($topup->paymentMethodLabel()) · {{ $topup->paymentMethodLabel() }}@endif</span>
                                    </span>
                                    <span class="flex items-center gap-3">
                                        <span class="text-right"><span class="block font-semibold text-ink-900">{{ $topup->formattedCredit() }}</span><span class="block text-xs text-ink-500">doou {{ $topup->formattedAmount() }}</span></span>
                                        <x-ui.badge :color="match ($topup->status) { 'paid' => 'palm', 'canceled' => 'red', default => 'sand' }">{{ $topup->statusLabel() }}</x-ui.badge>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            {{-- Dados para as compras --}}
            <section class="rounded-3xl border border-sand-200 bg-white p-6 lg:sticky lg:top-24" aria-labelledby="dados-title" id="dados">
                <h2 id="dados-title" class="text-lg font-extrabold tracking-tight text-ink-950">Meus dados</h2>
                <p class="mt-1 text-sm text-ink-500">Usados nas compras para identificar você e entregar os itens.</p>
                <form method="POST" action="{{ route('account.profile') }}" class="mt-5 space-y-4" novalidate data-submit-once>
                    @csrf @method('PUT')
                    <x-store.form-field name="customer_name" label="Nome completo" icon="user">
                        <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $customer->name) }}" required maxlength="120" class="input pl-11" autocomplete="name"
                               aria-describedby="{{ $describedBy('customer_name') }}" @error('customer_name') aria-invalid="true" @enderror>
                    </x-store.form-field>
                    <x-store.form-field name="customer_cpf" label="CPF" icon="id-card">
                        <input type="text" id="customer_cpf" name="customer_cpf" value="{{ old('customer_cpf', $customer->cpf) ? \App\Support\Cpf::format(old('customer_cpf', $customer->cpf)) : '' }}" required class="input pl-11"
                               inputmode="numeric" maxlength="14" placeholder="000.000.000-00" autocomplete="off" data-mask="cpf"
                               aria-describedby="{{ $describedBy('customer_cpf') }}" @error('customer_cpf') aria-invalid="true" @enderror>
                    </x-store.form-field>
                    <x-store.form-field name="customer_email" label="E-mail" icon="mail">
                        <input type="email" id="customer_email" name="customer_email" value="{{ old('customer_email', $customer->email) }}" required maxlength="160" autocomplete="email" class="input pl-11"
                               aria-describedby="{{ $describedBy('customer_email') }}" @error('customer_email') aria-invalid="true" @enderror>
                    </x-store.form-field>
                    <x-store.form-field name="customer_phone" label="WhatsApp" icon="phone" optional>
                        <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone', $customer->phone) ? \App\Support\Mask::formatPhone(old('customer_phone', $customer->phone)) : '' }}" class="input pl-11"
                               inputmode="tel" maxlength="15" placeholder="(11) 98765-4321" autocomplete="tel-national" data-mask="phone"
                               aria-describedby="{{ $describedBy('customer_phone') }}" @error('customer_phone') aria-invalid="true" @enderror>
                    </x-store.form-field>
                    <x-store.form-field name="character_id" label="ID do personagem" icon="key-round" optional>
                        <input type="text" id="character_id" name="character_id" value="{{ old('character_id', $customer->character_id) }}" maxlength="20" autocomplete="off" class="input pl-11"
                               aria-describedby="{{ $describedBy('character_id') }}" @error('character_id') aria-invalid="true" @enderror>
                    </x-store.form-field>
                    <p class="flex gap-2 text-xs leading-5 text-ink-500"><x-icon name="lock" class="mt-0.5 size-3.5 shrink-0" /> CPF, e-mail e WhatsApp ficam criptografados. Só a administração da loja tem acesso.</p>
                    <x-ui.button type="submit" block icon="check">Salvar dados</x-ui.button>
                </form>
            </section>
        </div>
    </div>
</x-layouts.store>
