{{-- Aviso exibido ao clicar em "Comprar agora" nesta versão demonstrativa (sem pagamentos). --}}
<dialog class="buy-dialog" id="buy-dialog" aria-labelledby="buy-dialog-title" data-buy-dialog>
    <form method="dialog" class="buy-dialog__close-form">
        <button type="submit" class="buy-dialog__close" aria-label="Fechar"><x-icon name="x" /></button>
    </form>
    <span class="buy-dialog__icon"><x-icon name="info" /></span>
    <h2 id="buy-dialog-title" class="buy-dialog__title">Loja em versão demonstrativa</h2>
    <p class="buy-dialog__text">
        As compras ainda não estão disponíveis: nenhum pagamento é feito por este site.
        Fale com a equipe no Discord para saber quando a loja abrir.
    </p>
    <div class="buy-dialog__actions">
        @if ($store->discordUrl())
            <a href="{{ $store->discordUrl() }}" class="shop-btn shop-btn--primary" target="_blank" rel="noopener noreferrer"><x-icon name="discord" /> Ir para o Discord</a>
        @endif
        <form method="dialog"><button type="submit" class="shop-btn shop-btn--ghost">Entendi</button></form>
    </div>
</dialog>
