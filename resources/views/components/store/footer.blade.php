<footer class="site-footer">
    <div class="site-footer__glow" aria-hidden="true"></div>
    <div class="site-footer__fronds" aria-hidden="true"></div>
    <div class="container">
        <div class="site-footer__grid">
            <div class="site-footer__brand">
                <img src="{{ $store->logoUrl() }}" alt="{{ $store->name() }}" width="175" height="126" class="site-footer__logo" loading="lazy">
                <p class="site-footer__about">{{ $store->get('short_description') }}</p>
                @if ($store->discordUrl())
                    <x-ui.button :href="$store->discordUrl()" variant="ghost" size="sm" icon="discord" external>
                        Comunidade no Discord
                    </x-ui.button>
                @endif
            </div>

            <nav class="site-footer__col" aria-label="Loja">
                <h2 class="site-footer__title">Loja</h2>
                <ul>
                    <x-store.nav-items />
                </ul>
            </nav>

            <nav class="site-footer__col" aria-label="Informações">
                <h2 class="site-footer__title">Informações</h2>
                <ul>
                    <li><a href="{{ route('info') }}#como-funciona">Como funciona</a></li>
                    <li><a href="{{ route('info') }}#termos">Termos e condições</a></li>
                    <li><a href="{{ route('info') }}#avisos">Avisos importantes</a></li>
                </ul>
            </nav>

            <div class="site-footer__col">
                <h2 class="site-footer__title">Contato</h2>
                <ul>
                    @if ($store->contactEmail())
                        <li><a href="mailto:{{ $store->contactEmail() }}"><x-icon name="mail" /> {{ $store->contactEmail() }}</a></li>
                    @endif
                    @if ($store->discordUrl())
                        <li><a href="{{ $store->discordUrl() }}" target="_blank" rel="noopener noreferrer"><x-icon name="discord" /> Suporte via Discord</a></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="site-footer__legal">
            <p>
                {{ $store->name() }} é um servidor independente de GTA V Roleplay na plataforma FiveM.
                Não é afiliado, aprovado, patrocinado ou endossado pela Rockstar Games ou pela Take-Two Interactive.
                Todos os itens são exclusivamente virtuais e válidos apenas dentro do servidor.
            </p>
            <p class="site-footer__copy">&copy; {{ now()->year }} {{ $store->name() }}. Todos os direitos reservados.</p>
        </div>
    </div>
</footer>
