// Back-office : menu latéral sur téléphone
const sidebar = document.getElementById('admin-sidebar');
const overlay = document.querySelector('[data-admin-overlay]');

function setMenu(open) {
    if (!sidebar) return;
    sidebar.toggleAttribute('data-open', open);
    if (overlay) overlay.hidden = !open;
    document.querySelectorAll('[data-admin-menu]').forEach((b) => b.setAttribute('aria-expanded', String(open)));
    document.body.classList.toggle('overflow-hidden', open);
}

document.querySelectorAll('[data-admin-menu]').forEach((btn) =>
    btn.addEventListener('click', () => setMenu(!sidebar.hasAttribute('data-open'))),
);
overlay?.addEventListener('click', () => setMenu(false));

// Aperçu immédiat des images choisies dans un formulaire
document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const img = document.getElementById(input.dataset.preview);
        const file = input.files?.[0];
        if (img && file) {
            img.src = URL.createObjectURL(file);
            img.hidden = false;
        }
    });
});

// Anti double envoi
document.querySelectorAll('form[data-once]').forEach((form) =>
    form.addEventListener('submit', () => form.querySelectorAll('button[type="submit"]').forEach((b) => (b.disabled = true))),
);

// Listes éditables (offres, étapes, champs de formulaire, logos clients…)
function reindex(repeater) {
    const base = repeater.dataset.repeater + '[';
    // Remplace l'index qui suit le nom de la liste : « offers[3][title] » → « offers[i][title] »
    const renumber = (value, i) => {
        if (!value.startsWith(base)) return value;
        const end = value.indexOf(']', base.length);
        return end === -1 ? value : base + i + value.slice(end);
    };
    repeater.querySelectorAll(':scope > [data-items] > [data-item]').forEach((item, i) => {
        item.querySelectorAll('[name]').forEach((el) => { el.name = renumber(el.name, i); });
        item.querySelectorAll('[data-key]').forEach((el) => { el.id = el.dataset.key + '-' + i; });
        item.querySelectorAll('[data-for]').forEach((el) => { el.htmlFor = el.dataset.for + '-' + i; });
    });
}

document.querySelectorAll('[data-repeater]').forEach((repeater) => {
    const list = repeater.querySelector(':scope > [data-items]');
    const tpl = repeater.querySelector(':scope > template[data-template]');

    repeater.querySelector(':scope > [data-add]')?.addEventListener('click', () => {
        list.appendChild(tpl.content.cloneNode(true));
        reindex(repeater);
        list.lastElementChild?.querySelector('input, textarea, select')?.focus();
    });

    repeater.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-up], [data-down], [data-remove]');
        if (!btn) return;
        const item = btn.closest('[data-item]');
        if (!item || item.parentElement !== list) return;
        if (btn.hasAttribute('data-remove')) item.remove();
        if (btn.hasAttribute('data-up') && item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
        if (btn.hasAttribute('data-down') && item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
        reindex(repeater);
    });
});
