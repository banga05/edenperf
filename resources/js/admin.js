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

// Tableau de bord : info-bulle des barres du graphique (survol et clavier)
document.querySelectorAll('[data-chart]').forEach((chart) => {
    const tip = chart.querySelector('[data-chart-tip]');
    const show = (bar) => {
        tip.innerHTML = bar.dataset.tip;
        tip.hidden = false;
        const c = chart.getBoundingClientRect();
        const b = bar.getBoundingClientRect();
        const left = Math.min(Math.max(b.left - c.left + b.width / 2 - tip.offsetWidth / 2, 0), c.width - tip.offsetWidth);
        tip.style.left = left + 'px';
        tip.style.top = Math.max(b.top - c.top + b.height - (bar.querySelector('.flex-col-reverse')?.offsetHeight || 0) - tip.offsetHeight - 30, 0) + 'px';
    };
    chart.querySelectorAll('[data-tip]').forEach((bar) => {
        bar.addEventListener('mouseenter', () => show(bar));
        bar.addEventListener('focus', () => show(bar));
        bar.addEventListener('mouseleave', () => (tip.hidden = true));
        bar.addEventListener('blur', () => (tip.hidden = true));
    });
});

// Menu latéral : groupes repliables, état mémorisé sur l'appareil
document.querySelectorAll('details[data-nav-group]').forEach((group) => {
    const key = 'eden-nav-' + group.dataset.navGroup;
    try {
        const saved = localStorage.getItem(key);
        if (saved !== null && !group.hasAttribute('data-active')) group.open = saved === '1';
    } catch (e) { /* stockage indisponible : on garde l'état par défaut */ }
    group.addEventListener('toggle', () => {
        try { localStorage.setItem(key, group.open ? '1' : '0'); } catch (e) { /* ignoré */ }
    });
});

// Mon compte : afficher / masquer un mot de passe
document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        btn.classList.toggle('text-brand-700', show);
    });
});

// Mon compte : jauge de solidité du nouveau mot de passe
document.querySelectorAll('[data-password-strength]').forEach((input) => {
    const wrap = input.closest('label');
    const bars = wrap.querySelectorAll('[data-strength-bar]');
    const label = wrap.querySelector('[data-strength-label]');
    const levels = [
        ['Trop court', 'bg-red-500'],
        ['Faible', 'bg-red-500'],
        ['Moyen', 'bg-amber-500'],
        ['Bon', 'bg-brand-600'],
        ['Excellent', 'bg-green-600'],
    ];
    input.addEventListener('input', () => {
        const v = input.value;
        let score = 0;
        if (v.length >= 10) {
            score = 1;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/[0-9]/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 16) score++;
        }
        const [text, color] = levels[score];
        bars.forEach((bar, i) => {
            bar.className = 'h-1.5 flex-1 rounded-full transition ' + (v && i < Math.max(score, 1) ? color : 'bg-slate-200');
        });
        label.textContent = v ? text + (score < 3 ? ' : mélangez majuscules, chiffres et symboles.' : '') : 'Utilisez des lettres, des chiffres et des symboles.';
    });
});
