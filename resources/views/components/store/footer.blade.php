<footer class="site-footer mt-24 bg-ink-950 text-ink-400">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.5fr_1fr_1fr_1fr]">
        <div>
            <img src="{{ $store->logoUrl() }}" alt="{{ $store->name() }}" width="175" height="126" class="h-16 w-auto" loading="lazy">
            <p class="mt-5 max-w-xs text-sm leading-6">{{ $store->get('short_description') }}</p>
        </div>

        <nav aria-label="Loja">
            <h2 class="text-xs font-bold uppercase tracking-wider text-white">Loja</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                <x-store.nav-items class="transition hover:text-white" active-class="text-white" />
            </ul>
        </nav>

        <nav aria-label="Informações">
            <h2 class="text-xs font-bold uppercase tracking-wider text-white">Informações</h2>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a class="transition hover:text-white" href="{{ route('info') }}#como-funciona">Como funciona</a></li>
                <li><a class="transition hover:text-white" href="{{ route('info') }}#termos">Termos e condições</a></li>
                <li><a class="transition hover:text-white" href="{{ route('info') }}#privacidade">Privacidade</a></li>
                <li><a class="transition hover:text-white" href="{{ route('info') }}#avisos">Avisos importantes</a></li>
            </ul>
        </nav>

        <div>
            <h2 class="text-xs font-bold uppercase tracking-wider text-white">Atendimento</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @if ($store->discordUrl())
                    <li>
                        <a href="{{ $store->discordUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border border-white/10 px-4 py-2.5 font-semibold text-white transition hover:bg-white/5">
                            <x-icon name="discord" class="size-4" /> Suporte no Discord
                        </a>
                    </li>
                @endif
                @if ($store->contactEmail())
                    <li><a href="mailto:{{ $store->contactEmail() }}" class="inline-flex items-center gap-2 transition hover:text-white"><x-icon name="mail" class="size-4" /> {{ $store->contactEmail() }}</a></li>
                @endif
                @if ($store->instagramUrl())
                    <li><a href="{{ $store->instagramUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 transition hover:text-white"><x-icon name="instagram" class="size-4" /> Instagram</a></li>
                @endif
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 text-xs leading-5 sm:px-6 md:flex-row md:items-start md:justify-between">
            <p class="max-w-3xl">
                {{ $store->name() }} é um servidor independente de GTA V Roleplay na plataforma FiveM.
                Não é afiliado, aprovado, patrocinado ou endossado pela Rockstar Games ou pela Take-Two Interactive.
                Todos os itens são exclusivamente virtuais e válidos apenas dentro do servidor.
            </p>
            <p class="shrink-0">&copy; {{ now()->year }} {{ $store->name() }}. Todos os direitos reservados.</p>
        </div>
    </div>
</footer>
