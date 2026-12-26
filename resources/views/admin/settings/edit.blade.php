<x-layouts.admin title="Configurações">
    <x-admin.page-header title="Configurações da loja" subtitle="Informações públicas exibidas no site. Acesso exclusivo do Dono." />

    <form method="POST" enctype="multipart/form-data" class="admin-form admin-form--split" action="{{ route('admin.settings.update') }}">
        @csrf @method('PUT')

        <div class="admin-form__main">
            <section class="admin-card">
                <h2 class="admin-card__title">Identidade</h2>
                <x-admin.field name="name" label="Nome da loja" required>
                    <input type="text" id="name" name="name" value="{{ old('name', $settings->get('name')) }}" required maxlength="60">
                </x-admin.field>
                <x-admin.field name="short_description" label="Descrição curta" hint="Usada no rodapé e nos resultados de busca do Google.">
                    <input type="text" id="short_description" name="short_description" value="{{ old('short_description', $settings->get('short_description')) }}" maxlength="255">
                </x-admin.field>
                <x-admin.field name="logo" label="Logo" hint="PNG ou WEBP com fundo transparente, até 2 MB. A versão branca funciona melhor no fundo escuro.">
                    <x-admin.image-input name="logo" :current="$settings->logoUrl()" accept="image/png,image/webp" contain />
                </x-admin.field>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title">Contato</h2>
                <x-admin.field name="discord_url" label="Link de convite do Discord" hint="Ex.: https://discord.gg/seu-convite">
                    <div class="field"><x-icon name="discord" class="field__icon" />
                        <input type="url" id="discord_url" name="discord_url" value="{{ old('discord_url', $settings->get('discord_url')) }}" maxlength="255" placeholder="https://discord.gg/…">
                    </div>
                </x-admin.field>
                <x-admin.field name="instagram_url" label="Instagram (opcional)" hint="Link do perfil. Aparece no cartão “Entre em contato” da página inicial.">
                    <div class="field"><x-icon name="instagram" class="field__icon" />
                        <input type="url" id="instagram_url" name="instagram_url" value="{{ old('instagram_url', $settings->get('instagram_url')) }}" maxlength="255" placeholder="https://instagram.com/…">
                    </div>
                </x-admin.field>
                <x-admin.field name="contact_email" label="E-mail de contato" hint="Exigido pelas regras da Cfx.re para lojas de servidores. Exibido no rodapé.">
                    <div class="field"><x-icon name="mail" class="field__icon" />
                        <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings->get('contact_email')) }}" maxlength="160" placeholder="contato@seudominio.com">
                    </div>
                </x-admin.field>
                @if (! $settings->contactEmail())
                    <p class="admin-alert admin-alert--warning"><x-icon name="triangle-alert" /> <span>O e-mail de contato ainda não foi definido.</span></p>
                @endif
            </section>

        </div>

        <aside class="admin-form__side">
            <section class="admin-card">
                <h2 class="admin-card__title">Planos VIP</h2>
                <x-admin.field name="vip_quarterly_discount" label="Desconto trimestral (%)" hint="0 esconde a opção “Trimestral” na página de planos.">
                    <input type="number" id="vip_quarterly_discount" name="vip_quarterly_discount" value="{{ old('vip_quarterly_discount', $settings->get('vip_quarterly_discount', 0)) }}" min="0" max="90">
                </x-admin.field>
            </section>
            <section class="admin-card">
                <h2 class="admin-card__title"><x-icon name="webhook" /> Discord</h2>
                <p class="admin-card__text">Os avisos de pedido realizado, cancelado e pago são configurados em <a href="{{ route('admin.webhooks.edit') }}">Webhooks</a>.</p>
            </section>

            <section class="admin-card">
                <h2 class="admin-card__title">Banner e frase</h2>
                <p class="admin-card__text">A frase de impacto e a imagem do topo são editadas em <a href="{{ route('admin.banners.index') }}">Banners</a>.</p>
            </section>
            <div class="admin-form__actions">
                <x-ui.button type="submit" icon="check">Salvar configurações</x-ui.button>
            </div>
        </aside>
    </form>

</x-layouts.admin>
