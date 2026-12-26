<x-layouts.store title="Planos VIP" description="Conheça os planos VIP Prata, Ouro e Diamante do TROPICAL ROLEPLAY.">
    @php
        $tierIcon = fn ($plan) => match ($plan->tier) {
            'diamond' => 'bg-ocean-50 text-diamond',
            'gold' => 'bg-amber-50 text-gold',
            default => 'bg-sand-100 text-silver',
        };
    @endphp

    <x-ui.page-hero eyebrow="Assinaturas VIP" title="Escolha o seu nível"
        subtitle="Três planos, um objetivo: deixar a sua história na Tropical ainda maior. Compare os benefícios e encontre o que combina com o seu estilo de jogo.">
        @if ($discount > 0)
            <fieldset class="mt-8 inline-flex rounded-xl bg-white p-1 ring-1 ring-sand-300" data-billing>
                <legend class="sr-only">Período de exibição dos preços</legend>
                <label class="cursor-pointer">
                    <input type="radio" name="periodo" value="monthly" checked class="peer sr-only">
                    <span class="block rounded-lg px-4 py-2 text-sm font-semibold text-ink-600 transition peer-checked:bg-ink-900 peer-checked:text-white">Mensal</span>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="periodo" value="quarterly" class="peer sr-only">
                    <span class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-ink-600 transition peer-checked:bg-ink-900 peer-checked:text-white">
                        Trimestral <span class="rounded-full bg-palm-50 px-2 py-0.5 text-[11px] font-bold text-palm-700">-{{ $discount }}%</span>
                    </span>
                </label>
            </fieldset>
        @endif
    </x-ui.page-hero>

    {{-- ===================== PLANOS ===================== --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6" aria-label="Planos disponíveis">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ($plans as $plan)
                <article @class([
                    'plan', 'plan--'.$plan->tier, 'plan--featured' => $plan->recommended,
                    'relative flex flex-col rounded-3xl bg-white p-7',
                    'border-2 border-ocean-600 shadow-xl shadow-ocean-900/10' => $plan->recommended,
                    'border border-sand-200' => ! $plan->recommended,
                ]) aria-labelledby="plano-{{ $plan->slug }}">
                    @if ($plan->recommended)
                        <span class="absolute -top-3 left-7 inline-flex items-center gap-1 rounded-full bg-ocean-600 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white"><x-icon name="star" class="size-3" /> Recomendado</span>
                    @endif

                    <header class="flex items-center gap-3">
                        <span class="grid size-11 place-items-center rounded-xl {{ $tierIcon($plan) }}"><x-icon :name="$plan->icon" class="size-5" /></span>
                        <div>
                            <h2 id="plano-{{ $plan->slug }}" class="text-lg font-bold text-ink-900">{{ $plan->name }}</h2>
                            <p class="text-sm text-ink-500">{{ $plan->tagline }}</p>
                        </div>
                    </header>

                    <div class="mt-6" aria-live="polite">
                        <p class="text-xs font-semibold uppercase tracking-wider text-ink-400">Preço demonstrativo</p>
                        <p class="mt-1 flex items-baseline gap-1">
                            <span class="text-4xl font-extrabold tracking-tight text-ink-950"
                                  data-monthly="{{ $plan->formattedPrice() }}"
                                  data-quarterly="{{ $plan->formattedQuarterlyPrice($discount) }}">{{ $plan->formattedPrice() }}</span>
                            <span class="text-sm text-ink-500"
                                  data-monthly="/ {{ $plan->durationLabel() }}"
                                  data-quarterly="/ {{ $plan->durationDays * 3 }} dias">/ {{ $plan->durationLabel() }}</span>
                        </p>
                        @if ($discount > 0)
                            <p class="mt-1 text-xs font-medium text-palm-600" data-quarterly-only hidden>
                                Equivale a {{ \App\Support\Money::brl(intdiv($plan->quarterlyPriceCents($discount), 3)) }} por mês
                            </p>
                        @endif
                    </div>

                    <ul class="mt-6 flex-1 space-y-3 border-t border-sand-200 pt-6 text-sm text-ink-700">
                        @foreach ($plan->benefits as $benefit)
                            <li class="flex gap-3"><x-icon name="check" class="mt-0.5 size-4 text-palm-600" /> {{ $benefit }}</li>
                        @endforeach
                    </ul>

                    <div class="mt-8">
                        <x-ui.button href="#comparativo" :variant="$plan->recommended ? 'primary' : 'secondary'" icon-end="arrow-right" block>Comparar benefícios</x-ui.button>
                        <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-ink-500"><x-icon name="info" class="size-3.5" /> Indisponível na versão demonstrativa</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- ===================== COMPARATIVO ===================== --}}
    <section class="bg-sand-100 py-16" id="comparativo" aria-labelledby="comparativo-title">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <x-ui.section-heading eyebrow="Comparativo" title="Lado a lado" title-id="comparativo-title" subtitle="Veja exatamente o que cada plano oferece." />

            <div class="relative mt-8 overflow-x-auto rounded-3xl border border-sand-200 bg-white" role="region" aria-labelledby="comparativo-title" tabindex="0">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-sand-200">
                            <th scope="col" class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-ink-500">Benefício</th>
                            @foreach ($plans as $plan)
                                <th scope="col" @class(['px-6 py-4 text-center', 'bg-ocean-50/60' => $plan->recommended])>
                                    <span class="inline-flex items-center gap-2 font-bold text-ink-900"><x-icon :name="$plan->icon" class="size-4" /> {{ $plan->name }}</span>
                                    @if ($plan->recommended)<small class="block text-[11px] font-semibold text-ocean-700">Recomendado</small>@endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-200">
                        @foreach ($comparison as $row)
                            <tr>
                                <th scope="row" class="px-6 py-3.5 font-medium text-ink-700">{{ $row['label'] }}</th>
                                @foreach ($plans as $plan)
                                    @php $value = $row['values'][$loop->index] ?? false; @endphp
                                    <td @class(['px-6 py-3.5 text-center', 'bg-ocean-50/60' => $plan->recommended])>
                                        @if ($value === true)
                                            <x-icon name="circle-check" class="mx-auto size-5 text-palm-600" /><span class="sr-only">Incluso</span>
                                        @elseif ($value === false)
                                            <x-icon name="minus" class="mx-auto size-5 text-ink-300" /><span class="sr-only">Não incluso</span>
                                        @else
                                            <span class="font-semibold text-ink-900">{{ $value }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <th scope="row" class="px-6 py-4 font-semibold text-ink-900">Preço demonstrativo</th>
                            @foreach ($plans as $plan)
                                <td @class(['px-6 py-4 text-center', 'bg-ocean-50/60' => $plan->recommended])>
                                    <span class="text-base font-extrabold text-ink-950"
                                          data-monthly="{{ $plan->formattedPrice() }}"
                                          data-quarterly="{{ $plan->formattedQuarterlyPrice($discount) }}">{{ $plan->formattedPrice() }}</span>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ===================== PERGUNTAS FREQUENTES ===================== --}}
    <section class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[1fr_1.4fr]" aria-labelledby="faq-title">
        <div>
            <x-ui.section-heading eyebrow="Dúvidas" title="Perguntas frequentes" title-id="faq-title" subtitle="Não encontrou o que procurava? Fale com a equipe no Discord." />
            @if ($store->discordUrl())
                <x-ui.button :href="$store->discordUrl()" icon="discord" external class="mt-6">Falar com a equipe</x-ui.button>
            @endif
        </div>
        <div class="divide-y divide-sand-200 rounded-2xl border border-sand-200 bg-white">
            @foreach ($faq as $item)
                <details class="group px-5 py-1" name="faq-vip" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-4 text-[15px] font-semibold text-ink-900 [&::-webkit-details-marker]:hidden">
                        {{ $item['q'] }}
                        <x-icon name="chevron-down" class="size-5 text-ink-400 transition group-open:rotate-180" />
                    </summary>
                    <p class="pb-5 text-sm leading-6 text-ink-600">{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-layouts.store>
