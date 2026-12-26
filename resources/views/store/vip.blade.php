<x-layouts.store title="Planos VIP" description="Conheça os planos VIP Prata, Ouro e Diamante do TROPICAL ROLEPLAY (versão demonstrativa).">

    {{-- ===================== CABEÇALHO ===================== --}}
    <section class="vip-hero" aria-labelledby="vip-title">
        <div class="vip-hero__bg" aria-hidden="true"></div>
        <div class="container vip-hero__inner">
            <span class="eyebrow hero__anim" style="--d: 0">Assinaturas VIP</span>
            <h1 id="vip-title" class="vip-hero__title hero__anim" style="--d: 1">Escolha o seu nível</h1>
            <p class="vip-hero__subtitle hero__anim" style="--d: 2">
                Três planos, um objetivo: deixar a sua história na Tropical ainda maior.
                Compare os benefícios e encontre o que combina com o seu estilo de jogo.
            </p>

            @if ($discount > 0)
                <fieldset class="billing-toggle js-only hero__anim" style="--d: 3" data-billing>
                    <legend class="visually-hidden">Período de exibição dos preços</legend>
                    <label class="billing-toggle__option">
                        <input type="radio" name="periodo" value="monthly" checked>
                        <span>Mensal</span>
                    </label>
                    <label class="billing-toggle__option">
                        <input type="radio" name="periodo" value="quarterly">
                        <span>Trimestral</span>
                        <span class="billing-toggle__save">-{{ $discount }}%</span>
                    </label>
                    <span class="billing-toggle__thumb" aria-hidden="true"></span>
                </fieldset>
            @endif
        </div>
    </section>

    {{-- ===================== PLANOS ===================== --}}
    <section class="section section--tight plans" aria-label="Planos disponíveis">
        <div class="container">
            <div class="plan-grid">
                @foreach ($plans as $plan)
                    <article @class(['plan', 'plan--'.$plan->tier, 'plan--featured' => $plan->recommended])
                             aria-labelledby="plano-{{ $plan->slug }}" data-reveal style="--stagger: {{ $loop->index }}">
                        @if ($plan->recommended)
                            <span class="plan__ribbon"><x-icon name="star" /> Recomendado</span>
                        @endif

                        <header class="plan__head">
                            <span class="plan__icon"><x-icon :name="$plan->icon" /></span>
                            <h2 id="plano-{{ $plan->slug }}" class="plan__name">{{ $plan->name }}</h2>
                            <p class="plan__tagline">{{ $plan->tagline }}</p>
                        </header>

                        <div class="plan__price" aria-live="polite">
                            <span class="price__label">Preço demonstrativo</span>
                            <div class="plan__price-row">
                                <span class="plan__amount"
                                      data-monthly="{{ $plan->formattedPrice() }}"
                                      data-quarterly="{{ $plan->formattedQuarterlyPrice($discount) }}">{{ $plan->formattedPrice() }}</span>
                                <span class="plan__period"
                                      data-monthly="/ {{ $plan->durationLabel() }}"
                                      data-quarterly="/ {{ $plan->durationDays * 3 }} dias">/ {{ $plan->durationLabel() }}</span>
                            </div>
                            @if ($discount > 0)
                                <span class="plan__saving" data-quarterly-only hidden>
                                    Equivale a {{ \App\Support\Money::brl(intdiv($plan->quarterlyPriceCents($discount), 3)) }} por mês
                                </span>
                            @endif
                        </div>

                        <ul class="plan__benefits">
                            @foreach ($plan->benefits as $benefit)
                                <li><x-icon name="check" /> {{ $benefit }}</li>
                            @endforeach
                        </ul>

                        <div class="plan__actions">
                            <x-ui.button href="#comparativo" :variant="$plan->recommended ? 'primary' : 'ghost'" icon-end="arrow-right" class="plan__cta">
                                Comparar benefícios
                            </x-ui.button>
                            <span class="plan__note"><x-icon name="info" /> Indisponível na versão demonstrativa</span>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===================== COMPARATIVO ===================== --}}
    <section class="section section--alt" id="comparativo" aria-labelledby="comparativo-title">
        <div class="container">
            <div class="section-head" data-reveal>
                <x-ui.section-heading title-id="comparativo-title" eyebrow="Comparativo" title="Lado a lado"
                    subtitle="Veja exatamente o que cada plano oferece." />
            </div>

            <div class="compare-wrap" role="region" aria-labelledby="comparativo-title" tabindex="0" data-reveal>
                <table class="compare">
                    <thead>
                        <tr>
                            <th scope="col" class="compare__corner">Benefício</th>
                            @foreach ($plans as $plan)
                                <th scope="col" @class(['compare__plan', 'compare__plan--'.$plan->tier, 'is-featured' => $plan->recommended])>
                                    <x-icon :name="$plan->icon" />
                                    <span>{{ $plan->name }}</span>
                                    @if ($plan->recommended)
                                        <small>Recomendado</small>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comparison as $row)
                            <tr>
                                <th scope="row">{{ $row['label'] }}</th>
                                @foreach ($plans as $plan)
                                    @php $value = $row['values'][$loop->index] ?? false; @endphp
                                    <td @class(['is-featured' => $plan->recommended])>
                                        @if ($value === true)
                                            <x-icon name="circle-check" class="compare__yes" />
                                            <span class="visually-hidden">Incluso</span>
                                        @elseif ($value === false)
                                            <x-icon name="minus" class="compare__no" />
                                            <span class="visually-hidden">Não incluso</span>
                                        @else
                                            <span class="compare__text">{{ $value }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="compare__price-row">
                            <th scope="row">Preço demonstrativo</th>
                            @foreach ($plans as $plan)
                                <td @class(['is-featured' => $plan->recommended])>
                                    <span class="compare__price"
                                          data-monthly="{{ $plan->formattedPrice() }}"
                                          data-quarterly="{{ $plan->formattedQuarterlyPrice($discount) }}">{{ $plan->formattedPrice() }}</span>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="compare__hint"><x-icon name="arrow-right" /> Deslize a tabela para ver todos os planos</p>
        </div>
    </section>

    {{-- ===================== PERGUNTAS FREQUENTES ===================== --}}
    <section class="section" aria-labelledby="faq-title">
        <div class="container faq-layout">
            <div data-reveal>
                <x-ui.section-heading title-id="faq-title" eyebrow="Dúvidas" title="Perguntas frequentes"
                    subtitle="Não encontrou o que procurava? Fale com a equipe no Discord." />
                @if ($store->discordUrl())
                    <x-ui.button :href="$store->discordUrl()" icon="discord" external>Falar com a equipe</x-ui.button>
                @endif
            </div>

            <div class="faq" data-reveal>
                @foreach ($faq as $item)
                    <details class="faq__item" @if ($loop->first) open @endif>
                        <summary class="faq__q">
                            <span>{{ $item['q'] }}</span>
                            <x-icon name="chevron-down" class="faq__chevron" />
                        </summary>
                        <div class="faq__a"><p>{{ $item['a'] }}</p></div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.store>
