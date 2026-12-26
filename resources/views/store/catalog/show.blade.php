<x-layouts.store :title="$product->name" :description="$product->summary">
    <section class="pdp">
        <div class="container">
            <nav class="breadcrumb" aria-label="Você está em">
                <a href="{{ route('home') }}">Início</a>
                <x-icon name="chevron-right" />
                <a href="{{ route('products.index') }}">Produtos</a>
                <x-icon name="chevron-right" />
                @if ($product->category->parentSlug)
                    <a href="{{ route('products.index', ['categoria' => $product->category->parentSlug]) }}">{{ $product->category->parentName }}</a>
                    <x-icon name="chevron-right" />
                @endif
                <a href="{{ route('products.index', ['categoria' => $product->category->slug]) }}">{{ $product->category->name }}</a>
                <x-icon name="chevron-right" />
                <span aria-current="page">{{ $product->name }}</span>
            </nav>

            <div class="pdp__layout">
                {{-- ============ Coluna principal ============ --}}
                <div class="pdp__main">
                    <article class="panel pdp-hero">
                        <div class="pdp-hero__media">
                            <x-store.product-media :product="$product" size="large" :variant="crc32($product->slug)" />
                            @if ($product->hasDiscount())
                                <span class="discount-tag discount-tag--lg"><x-icon name="trending-down" /> -{{ $product->discountPercent() }}%</span>
                            @endif
                        </div>

                        <div class="pdp-hero__info">
                            <h1 class="pdp-hero__title">{{ $product->name }}</h1>

                            <ul class="pdp-hero__chips" aria-label="Informações rápidas">
                                <li class="info-chip">
                                    <a href="{{ route('products.index', ['categoria' => $product->category->slug]) }}">
                                        <x-icon :name="$product->category->icon" /> {{ $product->category->fullName() }}
                                    </a>
                                </li>
                                @if ($product->badge)
                                    <li class="info-chip info-chip--accent"><x-icon name="zap" /> {{ $product->badge }}</li>
                                @endif
                            </ul>

                            <div class="pdp-hero__price">
                                @if ($product->hasDiscount())
                                    <span class="pdp-hero__old">De <s>{{ $product->formattedComparePrice() }}</s></span>
                                @endif
                                <span class="pdp-hero__value">{{ $product->formattedPrice() }}</span>
                                <span class="pdp-hero__method">{{ $store->isDemo() ? 'À vista no Pix · preço demonstrativo' : 'À vista no Pix' }}</span>
                            </div>

                            <div class="pdp-hero__actions">
                                <form method="POST" action="{{ route('cart.add') }}" class="pdp-hero__buy pdp-hero__buybox">
                                    @csrf
                                    <input type="hidden" name="produto" value="{{ $product->slug }}">
                                    <button type="submit" name="comprar" value="1" class="shop-btn shop-btn--primary shop-btn--lg">
                                        <x-icon name="shopping-basket" /> Comprar agora
                                    </button>
                                    <button type="submit" class="shop-btn shop-btn--ghost shop-btn--lg">
                                        <x-icon name="plus" /> Adicionar ao carrinho
                                    </button>
                                </form>
                                <div class="pdp-hero__links">
                                    <a href="{{ $backUrl }}" class="pdp-hero__link"><x-icon name="arrow-left" /> Voltar ao catálogo</a>
                                    @if ($store->discordUrl())
                                        <a href="{{ $store->discordUrl() }}" class="pdp-hero__link" target="_blank" rel="noopener noreferrer"><x-icon name="discord" /> Tirar dúvidas</a>
                                    @endif
                                    <button type="button" class="pdp-hero__link" data-copy-link="{{ route('products.show', $product->slug) }}">
                                        <x-icon name="link" /> <span data-copy-label>Copiar link</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>

                    <article class="panel pdp-desc" aria-labelledby="descricao-title">
                        <h2 id="descricao-title" class="panel__title">Descrição</h2>

                        <div class="rich-text">{!! $product->descriptionHtml() !!}</div>

                        @if ($product->benefits)
                            <hr class="pdp-desc__sep">
                            <h3 class="pdp-desc__h3">Benefícios inclusos</h3>
                            <ul class="check-list">
                                @foreach ($product->benefits as $benefit)
                                    <li><x-icon name="circle-check" /> {{ $benefit }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($product->details)
                            <hr class="pdp-desc__sep">
                            <h3 class="pdp-desc__h3">Informações adicionais</h3>
                            <dl class="spec-list">
                                @foreach ($product->details as $label => $value)
                                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                        @endif

                        <p class="notice">
                            <x-icon name="info" />
                            @if ($store->isDemo())
                                <span>Pagamento online em breve: ao finalizar, o pedido fica registrado como “Aguardando pagamento” e nenhum valor é cobrado. Itens 100% virtuais, válidos apenas dentro do servidor.</span>
                            @else
                                <span>Pagamento via Pix, confirmado em segundos. Itens 100% virtuais, válidos apenas dentro do servidor.</span>
                            @endif
                        </p>
                    </article>
                </div>

                {{-- ============ Coluna lateral ============ --}}
                <aside class="pdp__side" aria-label="Informações da compra">
                    <div class="panel side-card">
                        <h2 class="side-card__title"><x-icon name="zap" /> Ativação no servidor</h2>
                        <p class="side-card__text">Os benefícios são vinculados ao seu personagem pela equipe da cidade logo após o pagamento.</p>
                    </div>
                    <div class="panel side-card">
                        <h2 class="side-card__title"><x-icon name="shield-check" /> Segurança total</h2>
                        <p class="side-card__text">{{ $store->isDemo() ? 'Itens 100% virtuais. Nenhum dado de pagamento é solicitado nesta versão.' : 'Pagamento processado pelo Mercado Pago. Seus dados ficam criptografados.' }}</p>
                    </div>
                    <div class="panel side-card">
                        <h2 class="side-card__title"><x-icon name="credit-card" /> Formas de pagamento</h2>
                        <p class="side-card__text">{{ $store->isDemo() ? 'Pix à vista, com aprovação automática (disponível quando a loja for aberta).' : 'Pix à vista, com aprovação automática.' }}</p>
                        <span class="side-card__pay" title="Pix"><x-icon name="pix" label="Pix" /></span>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    @if ($related)
        <section class="section section--tight similar" aria-labelledby="similares-title" data-carousel>
            <div class="container">
                <div class="similar__head">
                    <h2 id="similares-title" class="block-title">Produtos similares</h2>
                    <div class="carousel-nav">
                        <button type="button" class="carousel-nav__btn" data-carousel-prev aria-label="Anteriores"><x-icon name="chevron-left" /></button>
                        <button type="button" class="carousel-nav__btn" data-carousel-next aria-label="Próximos"><x-icon name="chevron-right" /></button>
                    </div>
                </div>
                <div class="carousel-track" data-carousel-track tabindex="0" aria-label="Lista de produtos similares">
                    @foreach ($related as $item)
                        <x-store.product-card :product="$item" :variant="$loop->index + 2" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

</x-layouts.store>
