/**
 * TROPICAL ROLEPLAY — interações da loja pública.
 * O Livewire (com Alpine embutido) cuida de carrinho, catálogo e status do Pix.
 * Aqui ficam só pequenos comportamentos em JavaScript puro, compatíveis com a CSP da loja.
 */

/* Cabeçalho: sombra ao rolar a página */
function initHeader() {
    const header = document.querySelector('[data-header]');
    if (!header) return;
    const update = () => header.toggleAttribute('data-scrolled', window.scrollY > 4);
    update();
    window.addEventListener('scroll', update, { passive: true });
}

/* Menu do celular: gaveta lateral com Esc, foco e rolagem travada */
function initDrawer() {
    const drawer = document.querySelector('[data-drawer]');
    const openButton = document.querySelector('[data-menu-open]');
    if (!drawer || !openButton) return;

    let lastFocused = null;

    const open = () => {
        lastFocused = document.activeElement;
        drawer.hidden = false;
        document.documentElement.classList.add('overflow-hidden');
        openButton.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(() => {
            drawer.dataset.open = '';
            drawer.querySelector('a[href], button, input')?.focus();
        });
    };

    const close = () => {
        if (drawer.hidden) return;
        delete drawer.dataset.open;
        openButton.setAttribute('aria-expanded', 'false');
        document.documentElement.classList.remove('overflow-hidden');
        setTimeout(() => {
            drawer.hidden = true;
            lastFocused?.focus();
        }, 200);
    };

    openButton.addEventListener('click', open);
    drawer.querySelectorAll('[data-menu-close]').forEach((el) => el.addEventListener('click', close));
    document.addEventListener('keydown', (event) => event.key === 'Escape' && close());
}

/* Avisos (toast): fecham sozinhos e também podem vir do Livewire */
function showToast({ message, type = 'success', link = null }) {
    const host = document.querySelector('[data-toasts]');
    if (!host || !message) return;

    const template = document.querySelector(type === 'error' ? '#toast-error' : '#toast-success');
    const toast = template.content.firstElementChild.cloneNode(true);
    toast.querySelector('[data-toast-text]').textContent = message;
    const action = toast.querySelector('[data-toast-link]');
    if (action) action.hidden = !link;
    host.append(toast);
    bindToast(toast);
}

function bindToast(toast) {
    const remove = () => {
        toast.dataset.leaving = '';
        setTimeout(() => toast.remove(), 200);
    };
    toast.querySelector('[data-toast-close]')?.addEventListener('click', remove);
    setTimeout(remove, 5000);
}

function initToasts() {
    document.querySelectorAll('[data-toast]').forEach(bindToast);
    document.addEventListener('livewire:init', () => {
        window.Livewire.on('toast', (event) => showToast(Array.isArray(event) ? event[0] : event));
    });
}

/* Copiar link do produto e o "Pix Copia e Cola" */
async function copy(text) {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch {
        return false;
    }
}

function initCopy() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy-link], [data-copy-text]');
        if (!button) return;

        const text = button.dataset.copyLink ?? document.querySelector(button.dataset.copyText)?.value;
        if (!text) return;

        const label = button.querySelector('[data-copy-label]');
        const original = label?.textContent;
        const ok = await copy(text);
        if (label) {
            label.textContent = ok ? 'Copiado!' : 'Copie manualmente';
            setTimeout(() => (label.textContent = original), 2200);
        }
    });
}

/* Máscaras de CPF, telefone e somente números (o servidor sempre valida de novo) */
function initMasks() {
    const formats = {
        cpf: (d) => d.slice(0, 11).replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2'),
        phone: (d) => {
            d = d.slice(0, 11);
            if (d.length <= 2) return d.length ? `(${d}` : '';
            if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
            if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
            return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
        },
        digits: (d) => d.slice(0, 20),
    };

    document.querySelectorAll('[data-mask]').forEach((input) => {
        const format = formats[input.dataset.mask];
        if (!format) return;
        input.addEventListener('input', () => (input.value = format(input.value.replace(/\D/g, ''))));
    });
}

/* Botão de envio: evita clique duplo enquanto o pedido é registrado */
function initSubmitOnce() {
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            // O botão clicado (um formulário pode ter vários botões de envio).
            const button = event.submitter ?? form.querySelector('[type="submit"]');
            if (button) {
                button.disabled = true;
                button.dataset.loading = '';
            }
        });
    });
}

/*
 * Formulários auxiliares (ex.: aplicar cupom) levam junto os campos já digitados em outro
 * formulário da página, para o jogador não perder o que preencheu ao recarregar a página.
 */
function initCarryFields() {
    document.querySelectorAll('form[data-carry-from]').forEach((form) => {
        form.addEventListener('submit', () => {
            const source = document.getElementById(form.dataset.carryFrom);
            if (!source) return;
            form.querySelectorAll('input[data-carried]').forEach((input) => input.remove());
            new FormData(source).forEach((value, name) => {
                if (name === '_token' || name === 'website' || typeof value !== 'string') return;
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                input.dataset.carried = '';
                form.append(input);
            });
        });
    });
}

/* Planos VIP: alterna preços mensal / trimestral */
function initBilling() {
    const toggle = document.querySelector('[data-billing]');
    if (!toggle) return;

    toggle.addEventListener('change', (event) => {
        const period = event.target.value === 'quarterly' ? 'quarterly' : 'monthly';
        document.querySelectorAll('[data-monthly][data-quarterly]').forEach((el) => {
            el.textContent = el.dataset[period];
        });
        document.querySelectorAll('[data-quarterly-only]').forEach((el) => (el.hidden = period !== 'quarterly'));
        toggle.dataset.period = period;
    });
}

/* Contagem regressiva do Pix */
function initCountdown() {
    document.addEventListener('livewire:init', () => window.Livewire.hook('morphed', tick));
    const timer = setInterval(tick, 1000);
    tick();

    function tick() {
        const el = document.querySelector('[data-expires-at]');
        if (!el) return clearInterval(timer);
        const out = el.querySelector('[data-countdown]');
        const seconds = Math.max(0, Math.floor((new Date(el.dataset.expiresAt) - Date.now()) / 1000));
        if (out) out.textContent = seconds > 0 ? `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}` : 'expirado';
    }
}

/* Vitrine da página inicial: abas por categoria e subcategoria */
function initShopTabs() {
    const shop = document.querySelector('[data-shop]');
    if (!shop) return;

    const select = (slug) => {
        const panel = shop.querySelector(`[data-shop-panel="${CSS.escape(slug)}"]`);
        if (!panel) return;
        shop.querySelectorAll('[data-shop-panel]').forEach((p) => (p.hidden = p !== panel));

        // Categoria principal ativa (a própria ou a "mãe" da subcategoria)
        const sub = shop.querySelector(`[data-shop-sub] [data-shop-tab="${CSS.escape(slug)}"]`)?.closest('[data-shop-sub]');
        const parent = sub?.dataset.shopSub ?? slug;
        shop.querySelectorAll('[data-shop-sub]').forEach((row) => (row.hidden = row.dataset.shopSub !== parent));
        shop.querySelectorAll('[data-shop-nav] [data-shop-tab]').forEach((tab) => tab.setAttribute('aria-selected', String(tab.dataset.shopTab === parent)));
        shop.querySelectorAll('[data-shop-sub] [data-shop-tab]').forEach((tab) => tab.setAttribute('aria-selected', String(tab.dataset.shopTab === slug)));
    };

    shop.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-shop-tab]');
        if (tab) select(tab.dataset.shopTab);
    });
}

/* Catálogo: abrir/fechar subcategorias (delegado: continua funcionando após o Livewire atualizar a lista) */
function initCategoryToggles() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cat-toggle]');
        if (!button) return;
        const list = document.getElementById(button.getAttribute('aria-controls'));
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(open));
        if (list) list.hidden = !open;
    });
}

/* Atalho "/" foca a busca */
function initSearchShortcut() {
    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.target.closest('input, textarea, select, [contenteditable]')) return;
        const input = document.querySelector('[data-search-input]') ?? document.querySelector('#header-busca');
        if (input) {
            event.preventDefault();
            input.focus();
        }
    });
}

initHeader();
initDrawer();
initToasts();
initCopy();
initMasks();
initSubmitOnce();
initCarryFields();
initBilling();
initCountdown();
initShopTabs();
initCategoryToggles();
initSearchShortcut();
