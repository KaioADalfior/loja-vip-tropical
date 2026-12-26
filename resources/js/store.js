/**
 * TROPICAL ROLEPLAY — interações da loja pública.
 * JavaScript puro, sem dependências.
 */

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Header: aplica fundo ao rolar a página */
function initHeader() {
    const header = document.querySelector('[data-header]');
    if (!header) return;

    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    update();
    window.addEventListener('scroll', update, { passive: true });
}

/* Menu mobile: abre/fecha gaveta com acessibilidade (Esc, foco, rolagem travada) */
function initDrawer() {
    const drawer = document.querySelector('[data-drawer]');
    const openButton = document.querySelector('[data-menu-open]');
    if (!drawer || !openButton) return;

    const panel = drawer.querySelector('.drawer__panel');
    let lastFocused = null;

    const focusables = () =>
        panel.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])');

    function open() {
        lastFocused = document.activeElement;
        drawer.hidden = false;
        document.body.classList.add('is-locked');
        openButton.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(() => {
            drawer.classList.add('is-open');
            focusables()[0]?.focus();
        });
    }

    function close() {
        if (drawer.hidden) return;
        drawer.classList.remove('is-open');
        openButton.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('is-locked');

        const finish = () => {
            drawer.hidden = true;
            lastFocused?.focus();
        };
        prefersReducedMotion ? finish() : panel.addEventListener('transitionend', finish, { once: true });
    }

    openButton.addEventListener('click', open);
    drawer.querySelectorAll('[data-menu-close]').forEach((el) => el.addEventListener('click', close));

    drawer.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
            return;
        }
        // Mantém o foco dentro da gaveta
        if (event.key === 'Tab') {
            const items = [...focusables()];
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // Fecha automaticamente ao passar para o layout desktop
    window.matchMedia('(min-width: 960px)').addEventListener('change', (e) => e.matches && close());
}

/* Revela elementos suavemente ao entrarem na tela */
function initReveal() {
    const elements = document.querySelectorAll('[data-reveal]');
    if (!elements.length) return;

    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        elements.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
    );

    elements.forEach((el) => observer.observe(el));
}

/* Hero: leve efeito de profundidade acompanhando o mouse (apenas desktop) */
function initHeroParallax() {
    const hero = document.querySelector('[data-hero]');
    const img = hero?.querySelector('[data-hero-img]');
    if (!hero || !img || prefersReducedMotion) return;
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    let frame = null;
    hero.addEventListener('pointermove', (event) => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
            const rect = hero.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            img.style.setProperty('--px', `${(-x * 18).toFixed(1)}px`);
            img.style.setProperty('--py', `${(-y * 12).toFixed(1)}px`);
            frame = null;
        });
    });

    hero.addEventListener('pointerleave', () => {
        img.style.setProperty('--px', '0px');
        img.style.setProperty('--py', '0px');
    });
}

/* Catálogo: ordenação automática, atalho "/" para busca e chip ativo visível */
function initCatalog() {
    const form = document.querySelector('[data-catalog-form]');
    if (!form) return;

    const sort = form.querySelector('[data-sort-select]');
    const search = form.querySelector('[data-search-input]');

    sort?.addEventListener('change', () => form.requestSubmit());

    document.addEventListener('keydown', (event) => {
        const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName ?? '');
        if (event.key === '/' && !typing && !event.ctrlKey && !event.metaKey) {
            event.preventDefault();
            search?.focus();
        }
    });

    // Remove parâmetros vazios/padrão para manter a URL limpa e compartilhável
    form.addEventListener('submit', () => {
        if (search && search.value.trim() === '') search.disabled = true;
        if (sort && sort.value === 'relevancia') sort.disabled = true;
    });

}

/* Página de produto: copiar link para compartilhar no Discord */
function initCopyLink() {
    document.querySelectorAll('[data-copy-link]').forEach((button) => {
        const label = button.querySelector('[data-copy-label]');
        const original = label?.textContent;

        button.addEventListener('click', async () => {
            const url = button.dataset.copyLink;
            try {
                await navigator.clipboard.writeText(url);
            } catch {
                // Alternativa para navegadores sem a API de área de transferência
                const field = Object.assign(document.createElement('textarea'), { value: url });
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.append(field);
                field.select();
                document.execCommand('copy');
                field.remove();
            }

            button.classList.add('is-copied');
            if (label) label.textContent = 'Link copiado!';
            setTimeout(() => {
                button.classList.remove('is-copied');
                if (label) label.textContent = original;
            }, 2200);
        });
    });
}

/* Página do pedido: copiar o Pix "copia e cola" */
function initCopyText() {
    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        const source = document.querySelector(button.dataset.copyText);
        const label = button.querySelector('[data-copy-label]');
        const original = label?.textContent;
        if (!source) return;

        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(source.value);
            } catch {
                source.select();
                document.execCommand('copy');
            }
            button.classList.add('is-copied');
            if (label) label.textContent = 'Copiado!';
            setTimeout(() => {
                button.classList.remove('is-copied');
                if (label) label.textContent = original;
            }, 2200);
        });
    });
}

/* Página do pedido: contagem regressiva do Pix e atualização automática quando o pagamento cai */
function initOrderStatus() {
    const box = document.querySelector('[data-order-status]');
    if (!box) return;

    const countdown = box.querySelector('[data-countdown]');
    const expiresAt = Date.parse(box.querySelector('[data-expires-at]')?.dataset.expiresAt ?? '');

    if (countdown && !Number.isNaN(expiresAt)) {
        const tick = () => {
            const left = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
            const min = String(Math.floor(left / 60)).padStart(2, '0');
            const sec = String(left % 60).padStart(2, '0');
            countdown.textContent = left > 0 ? `· faltam ${min}:${sec}` : '· prazo encerrado';
        };
        tick();
        setInterval(tick, 1000);
    }

    const current = box.dataset.currentStatus;
    let delay = 4000;
    const poll = async () => {
        if (document.visibilityState === 'visible') {
            try {
                const response = await fetch(box.dataset.orderStatus, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (response.ok) {
                    const data = await response.json();
                    if (data.status && data.status !== current) {
                        window.location.reload();
                        return;
                    }
                }
            } catch {
                /* sem conexão: tenta de novo */
            }
        }
        delay = Math.min(delay + 1000, 10000); // começa a cada 4 s e vai espaçando até 10 s
        setTimeout(poll, delay);
    };
    setTimeout(poll, delay);
}

/* Barra de categorias: abre/fecha subcategorias */
function initCategoryToggles() {
    document.querySelectorAll('[data-cat-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const list = document.getElementById(button.getAttribute('aria-controls'));
            if (!list) return;
            const open = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(open));
            list.hidden = !open;
        });
    });

    // Celular: mantém a categoria ativa visível na faixa horizontal
    if (window.matchMedia('(max-width: 959px)').matches) {
        document.querySelectorAll('.cat-sidebar .cat-item.is-active').forEach((item) => {
            const list = item.closest('.cat-sidebar__list');
            if (list) list.scrollLeft = item.offsetLeft - list.clientWidth / 2 + item.offsetWidth / 2;
        });
    }
}

/* Página inicial: troca a categoria exibida na vitrine sem recarregar */
function initShopTabs() {
    const shop = document.querySelector('[data-shop]');
    if (!shop) return;

    const tabs = [...shop.querySelectorAll('[data-shop-tab]')];
    const panels = [...shop.querySelectorAll('[data-shop-panel]')];

    function select(slug, { scroll = false } = {}) {
        const panel = panels.find((p) => p.dataset.shopPanel === slug);
        if (!panel) return false;

        panels.forEach((p) => (p.hidden = p !== panel));
        tabs.forEach((tab) => {
            const active = tab.dataset.shopTab === slug;
            tab.classList.toggle('is-active', active);
            active ? tab.setAttribute('aria-current', 'true') : tab.removeAttribute('aria-current');
        });

        // Abre a categoria principal quando uma subcategoria é escolhida
        const tab = tabs.find((t) => t.dataset.shopTab === slug);
        const sub = tab?.closest('.cat-sidebar__sub');
        const toggle = sub && shop.querySelector(`[aria-controls="${sub.id}"]`);
        if (sub && toggle) {
            sub.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
        }

        if (scroll && window.matchMedia('(max-width: 959px)').matches) {
            panel.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'start' });
        }
        return true;
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', (event) => {
            if (select(tab.dataset.shopTab, { scroll: true })) {
                event.preventDefault();
                history.replaceState(null, '', `#loja-${tab.dataset.shopTab}`);
            }
        });
    });

    // Link direto: /#loja-carros
    const fromHash = location.hash.startsWith('#loja-') ? location.hash.slice(6) : null;
    if (fromHash) select(fromHash);
}

/* Carrossel horizontal com setas */
function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((carousel) => {
        const track = carousel.querySelector('[data-carousel-track]');
        const prev = carousel.querySelector('[data-carousel-prev]');
        const next = carousel.querySelector('[data-carousel-next]');
        if (!track) return;

        const update = () => {
            const max = track.scrollWidth - track.clientWidth - 2;
            if (prev) prev.disabled = track.scrollLeft <= 2;
            if (next) next.disabled = track.scrollLeft >= max;
            carousel.classList.toggle('is-static', max <= 0);
        };

        const step = (dir) => track.scrollBy({ left: dir * track.clientWidth * 0.9 });
        prev?.addEventListener('click', () => step(-1));
        next?.addEventListener('click', () => step(1));
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });
}

/* Aviso "Produto adicionado ao carrinho": some sozinho depois de alguns segundos */
function initToast() {
    const toast = document.querySelector('[data-toast]');
    if (!toast) return;

    const close = () => toast.classList.add('is-hiding');
    toast.querySelector('[data-toast-close]')?.addEventListener('click', close);
    toast.addEventListener('transitionend', () => toast.classList.contains('is-hiding') && toast.remove());
    setTimeout(close, 6000);
}

/* Máscaras dos campos da finalização (o servidor valida tudo de novo) */
function initMasks() {
    const formats = {
        digits: (d) => d,
        cpf: (d) => d.slice(0, 11).replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2'),
        phone: (d) => {
            d = d.slice(0, 11);
            if (d.length <= 2) return d.length ? `(${d}` : '';
            const split = d.length === 11 ? 7 : 6;
            return `(${d.slice(0, 2)}) ${d.slice(2, split)}${d.length > split ? '-' + d.slice(split) : ''}`;
        },
    };

    document.querySelectorAll('[data-mask]').forEach((input) => {
        const format = formats[input.dataset.mask];
        if (!format) return;
        input.addEventListener('input', () => {
            input.value = format(input.value.replace(/\D/g, ''));
        });
    });

    // Evita pedido duplicado por clique duplo
    document.querySelectorAll('[data-checkout-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-submit]');
            if (button) {
                setTimeout(() => (button.disabled = true), 0);
                button.setAttribute('aria-busy', 'true');
            }
        });
    });
}

/* Planos VIP: alterna preços entre mensal e trimestral */
function initBilling() {
    const toggle = document.querySelector('[data-billing]');
    if (!toggle) return;

    const thumb = toggle.querySelector('.billing-toggle__thumb');
    const options = [...toggle.querySelectorAll('.billing-toggle__option')];

    function apply(period) {
        document.querySelectorAll('[data-monthly][data-quarterly]').forEach((el) => {
            el.textContent = el.dataset[period];
        });
        document.querySelectorAll('[data-quarterly-only]').forEach((el) => {
            el.hidden = period !== 'quarterly';
        });

        const active = options.find((o) => o.querySelector('input').checked);
        if (thumb && active) {
            thumb.style.setProperty('--thumb-w', `${active.offsetWidth}px`);
            thumb.style.setProperty('--thumb-x', `${active.offsetLeft - 4}px`);
        }
    }

    toggle.addEventListener('change', (event) => apply(event.target.value));
    window.addEventListener('resize', () => apply(toggle.querySelector('input:checked').value));
    apply(toggle.querySelector('input:checked').value);
    // Reposiciona o indicador quando as fontes terminam de carregar
    document.fonts?.ready.then(() => apply(toggle.querySelector('input:checked').value));
}

initHeader();
initDrawer();
initBilling();
initCatalog();
initCopyLink();
initCopyText();
initOrderStatus();
initCategoryToggles();
initShopTabs();
initCarousels();
initToast();
initMasks();
initReveal();
initHeroParallax();
