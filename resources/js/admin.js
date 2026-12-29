/**
 * TROPICAL ROLEPLAY — interações do painel administrativo.
 * JavaScript puro, sem dependências. Nenhum dado sensível é tratado aqui.
 */

/* Menu lateral no celular */
function initSidebar() {
    const sidebar = document.querySelector('[data-admin-sidebar]');
    const button = document.querySelector('[data-admin-menu]');
    const backdrop = document.querySelector('[data-admin-backdrop]');
    if (!sidebar || !button || !backdrop) return;

    const toggle = (open) => {
        sidebar.classList.toggle('is-open', open);
        backdrop.hidden = !open;
        button.setAttribute('aria-expanded', String(open));
    };

    button.addEventListener('click', () => toggle(!sidebar.classList.contains('is-open')));
    backdrop.addEventListener('click', () => toggle(false));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && toggle(false));
}

/* Confirmação antes de excluir (diálogo próprio, sem alert do navegador) */
function initConfirm() {
    const dialog = document.querySelector('[data-confirm-dialog]');
    if (!dialog) return;

    const text = dialog.querySelector('[data-confirm-text]');
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') return;
            event.preventDefault();
            pendingForm = form;
            text.textContent = form.dataset.confirm;
            dialog.showModal();
        });
    });

    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'confirm' && pendingForm) {
            pendingForm.dataset.confirmed = '1';
            pendingForm.requestSubmit();
        }
        pendingForm = null;
    });
}

/* Gera o identificador (slug) a partir do nome enquanto o usuário não editar o campo */
function initSlug() {
    const source = document.querySelector('[data-slug-source]');
    const target = document.querySelector('[data-slug-target]');
    if (!source || !target) return;

    const slugify = (value) =>
        value
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 120);

    let manual = target.value !== '' && target.value !== slugify(source.value);
    target.addEventListener('input', () => (manual = target.value !== ''));
    source.addEventListener('input', () => {
        if (!manual) target.value = slugify(source.value);
    });
}

/* Pré-visualização da imagem escolhida */
function initImageInputs() {
    document.querySelectorAll('[data-image-input]').forEach((wrap) => {
        const input = wrap.querySelector('[data-image-file]');
        const preview = wrap.querySelector('[data-image-preview]');
        const empty = wrap.querySelector('[data-image-empty]');

        input?.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file || !file.type.startsWith('image/')) return;
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
            if (empty) empty.hidden = true;
        });
    });
}

/* Mostrar/ocultar URL do webhook enquanto digita */
function initSecretFields() {
    document.querySelectorAll('[data-secret]').forEach((wrap) => {
        const input = wrap.querySelector('input');
        wrap.querySelector('[data-secret-toggle]')?.addEventListener('click', () => {
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });
}

/* Filtros que se aplicam ao trocar a opção */
function initAutosubmit() {
    document.querySelectorAll('[data-autosubmit]').forEach((select) => {
        select.addEventListener('change', () => select.form?.requestSubmit());
    });
}

/* Mensagem de sucesso some sozinha */
function initFlash() {
    document.querySelectorAll('[data-flash]').forEach((el) => {
        setTimeout(() => {
            el.style.transition = 'opacity 400ms';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 450);
        }, 5000);
    });
}

/* Equipe: esconde as áreas quando o nível é Dono e trava as sub-permissões sem a área principal */
function initTeamForm() {
    const form = document.querySelector('[data-team-form]');
    if (!form) return;

    const permissions = form.querySelector('[data-permissions]');
    const ownerNote = form.querySelector('[data-owner-note]');

    const syncRole = () => {
        const checked = form.querySelector('[data-role-input]:checked');
        if (!checked) return; // a própria conta do Dono não mostra a escolha
        const owner = checked.value === 'owner';
        if (permissions) permissions.hidden = owner;
        if (ownerNote) ownerNote.hidden = !owner;
    };

    const syncSubs = () => {
        form.querySelectorAll('[data-parent]').forEach((label) => {
            const parent = form.querySelector(`[data-perm="${label.dataset.parent}"]`);
            const input = label.querySelector('input');
            const enabled = Boolean(parent && parent.checked);
            input.disabled = !enabled;
            label.classList.toggle('is-disabled', !enabled);
        });
    };

    form.querySelectorAll('[data-role-input]').forEach((input) => input.addEventListener('change', syncRole));
    form.querySelectorAll('[data-perm]').forEach((input) => input.addEventListener('change', syncSubs));
    syncRole();
    syncSubs();
}

initSidebar();
initConfirm();
initTeamForm();
initSlug();
initImageInputs();
initSecretFields();
initAutosubmit();
initFlash();
