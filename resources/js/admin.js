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
            const zone = input.closest('[data-dropzone]');
            zone?.querySelector('[data-placeholder]')?.setAttribute('hidden', '');
            zone?.querySelector('[data-change-hint]')?.removeAttribute('hidden');
        }
    });
});

// Anti double envoi
document.querySelectorAll('form[data-once]').forEach((form) =>
    // Désactivation différée : un bouton désactivé pendant l'envoi ne transmet plus sa valeur (ex. name="preset")
    form.addEventListener('submit', () => setTimeout(() => form.querySelectorAll('button[type="submit"]').forEach((b) => (b.disabled = true)))),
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

// Bouton qui ouvre / ferme un volet (ex. « Paiement reçu » dans Commandes)
document.querySelectorAll('[data-toggle-panel]').forEach((btn) => {
    const panel = document.getElementById(btn.dataset.togglePanel);
    btn.addEventListener('click', () => {
        if (!panel) return;
        panel.hidden = !panel.hidden;
        btn.setAttribute('aria-expanded', String(!panel.hidden));
        if (!panel.hidden) panel.querySelector('select, input')?.focus();
    });
});

// Fiche demande / inscription : bouton « Reporter » de la relance
document.querySelectorAll('[data-toggle-reminder]').forEach((btn) => {
    const panel = btn.closest('section')?.querySelector('[data-reminder-form]');
    btn.addEventListener('click', () => {
        if (!panel) return;
        panel.hidden = !panel.hidden;
        btn.setAttribute('aria-expanded', String(!panel.hidden));
        if (!panel.hidden) panel.querySelector('input')?.focus();
    });
});

// Suppression d'une note en deux clics (sans boîte de dialogue)
document.querySelectorAll('form[data-confirm-inline]').forEach((form) => {
    const btn = form.querySelector('button');
    const original = btn.textContent;
    form.addEventListener('submit', (e) => {
        if (form.dataset.armed) return;
        e.preventDefault();
        form.dataset.armed = '1';
        btn.textContent = btn.dataset.confirmLabel || 'Confirmer ?';
        btn.classList.add('!text-red-600', 'font-semibold');
        setTimeout(() => {
            delete form.dataset.armed;
            btn.textContent = original;
            btn.classList.remove('!text-red-600', 'font-semibold');
        }, 4000);
    });
});

// Messages tout prêts : choix du modèle, envoi WhatsApp / e-mail / copie, trace dans l'historique
document.querySelectorAll('[data-messages]').forEach((box) => {
    const data = box.querySelector('[data-templates]');
    if (!data) return;
    const templates = JSON.parse(data.textContent);
    const textarea = box.querySelector('[data-message]');
    const chips = box.querySelectorAll('[data-template]');
    let current = 0;

    chips.forEach((chip) => chip.addEventListener('click', () => {
        current = Number(chip.dataset.template);
        chips.forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
        textarea.value = templates[current].text;
    }));

    const log = (channel) => {
        const body = new FormData();
        body.append('channel', channel);
        body.append('label', templates[current].label);
        fetch(box.dataset.log, {
            method: 'POST',
            body,
            keepalive: true,
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', Accept: 'application/json' },
        }).catch(() => {});
    };

    box.querySelectorAll('[data-send]').forEach((btn) => btn.addEventListener('click', async () => {
        const channel = btn.dataset.send;
        const text = textarea.value.trim();
        if (!text) return textarea.focus();

        if (channel === 'whatsapp') {
            window.open(box.dataset.whatsapp + '?text=' + encodeURIComponent(text), '_blank', 'noopener');
        } else if (channel === 'email') {
            window.location.href = 'mailto:' + box.dataset.email + '?subject=' + encodeURIComponent(box.dataset.subject) + '&body=' + encodeURIComponent(text);
        } else {
            try {
                await navigator.clipboard.writeText(text);
            } catch (e) {
                textarea.select();
                document.execCommand('copy');
            }
            const label = btn.querySelector('[data-copy-label]');
            if (label) {
                label.textContent = 'Copié !';
                setTimeout(() => (label.textContent = 'Copier le texte'), 2000);
            }
        }
        log(channel);
    }));
});

// ─── Paramètres ───
// Formulaire long : signale les modifications non enregistrées (et prévient avant de quitter la page)
document.querySelectorAll('form[data-dirty-form]').forEach((form) => {
    const dot = form.querySelector('[data-dirty-dot]');
    const text = form.querySelector('[data-dirty-text]');
    let dirty = false;
    const mark = () => {
        if (dirty) return;
        dirty = true;
        dot?.classList.replace('bg-slate-300', 'bg-accent-500');
        if (text) {
            text.textContent = 'Modifications non enregistrées';
            text.classList.add('font-medium', 'text-ink');
        }
    };
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
    form.addEventListener('click', (e) => { if (e.target.closest('[data-add], [data-remove], [data-up], [data-down]')) mark(); });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    // Un champ obligatoire vide dans un bloc replié : on ouvre le bloc pour le montrer
    form.addEventListener('invalid', (e) => { const d = e.target.closest('details'); if (d) d.open = true; }, true);
});

// Sommaire : met en évidence la section visible
document.querySelectorAll('[data-settings-nav]').forEach((nav) => {
    const links = new Map([...nav.querySelectorAll('[data-nav-link]')].map((a) => [a.dataset.navLink, a]));
    const setActive = (id) => links.forEach((a, key) => {
        a.toggleAttribute('data-active', key === id);
        // Sommaire horizontal (téléphone) : garder l'onglet actif visible
        if (key === id && nav.scrollWidth > nav.clientWidth) nav.scrollTo({ left: a.offsetLeft - nav.clientWidth / 2 + a.offsetWidth / 2, behavior: 'smooth' });
    });
    const observer = new IntersectionObserver((entries) => {
        const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];
        if (visible) setActive(visible.target.id);
    }, { rootMargin: '-15% 0px -70% 0px' });
    document.querySelectorAll('[data-section]').forEach((s) => observer.observe(s));
    setActive(location.hash.slice(1) || links.keys().next().value);
});

// Bouton « Tester » WhatsApp et « Ouvrir » des liens : suivent la saisie
document.querySelectorAll('[data-whatsapp-input]').forEach((input) => {
    const link = input.parentElement.querySelector('[data-whatsapp-test]');
    input.addEventListener('input', () => { link.href = 'https://wa.me/' + input.value.replace(/\D/g, ''); });
});
document.querySelectorAll('[data-url-test]').forEach((link) => {
    const input = link.parentElement.querySelector('input');
    input.addEventListener('input', () => { link.href = input.value || '#'; });
});

// Chiffres clés : aperçu en direct
document.querySelectorAll('[data-stat]').forEach((box) => {
    const preview = document.querySelector(`[data-stat-preview="${box.dataset.stat}"]`);
    box.querySelectorAll('[data-stat-input]').forEach((input) => input.addEventListener('input', () => {
        const target = preview?.querySelector(`[data-p="${input.dataset.statInput}"]`);
        // Même règle que Site::statSuffix() : espace insécable avant « ans », « % »…
        if (target) target.textContent = input.dataset.statInput === 'suffix' && /^[\p{L}%]/u.test(input.value.trim()) ? ' ' + input.value.trim() : input.value;
    }));
});

// Messages tout prêts : titre / type / extrait du bloc replié mis à jour pendant la saisie
document.addEventListener('input', (e) => {
    const input = e.target.closest('[data-tpl-input]');
    if (!input) return;
    const item = input.closest('[data-template-item]');
    const kind = input.dataset.tplInput;
    if (kind === 'title') item.querySelector('[data-tpl-title]').textContent = input.value || 'Nouveau modèle';
    if (kind === 'text') item.querySelector('[data-tpl-excerpt]').textContent = input.value.replace(/\s+/g, ' ').slice(0, 110);
});
document.addEventListener('change', (e) => {
    const select = e.target.closest('[data-tpl-input="for"]');
    if (select) select.closest('[data-template-item]').querySelector('[data-tpl-for]').textContent = select.selectedOptions[0].textContent;
});

// Insertion d'un mot remplacé ({prenom}…) dans le dernier texte de message utilisé
let lastVarTarget = null;
document.addEventListener('focusin', (e) => { if (e.target.matches('[data-var-target]')) lastVarTarget = e.target; });
document.querySelectorAll('[data-insert-var]').forEach((btn) => btn.addEventListener('click', () => {
    const target = lastVarTarget && document.contains(lastVarTarget) ? lastVarTarget : null;
    if (!target) {
        btn.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-3px)' }, { transform: 'translateX(3px)' }, { transform: 'translateX(0)' }], 250);
        return;
    }
    const { selectionStart: s, selectionEnd: end, value } = target;
    target.value = value.slice(0, s) + btn.dataset.insertVar + value.slice(end);
    target.focus();
    target.selectionStart = target.selectionEnd = s + btn.dataset.insertVar.length;
    target.dispatchEvent(new Event('input', { bubbles: true }));
}));

// Zone image : glisser-déposer un fichier
document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.setAttribute('data-drag', ''); }));
    ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.removeAttribute('data-drag')));
    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        if (!e.dataTransfer?.files?.length) return;
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });
});

// Compteur de caractères (data-count = longueur conseillée)
document.querySelectorAll('[data-count]').forEach((field) => {
    const advised = Number(field.dataset.count);
    const counter = document.createElement('span');
    counter.className = 'mt-1 block text-right text-xs tabular-nums';
    field.insertAdjacentElement('afterend', counter);
    const update = () => {
        const n = field.value.length;
        counter.textContent = n + ' / ' + advised + (n > advised ? ' : un peu long, Google risque de couper' : '');
        counter.className = 'mt-1 block text-right text-xs tabular-nums ' + (n > advised ? 'text-amber-600' : 'text-slate-400');
    };
    field.addEventListener('input', update);
    update();
});

// Aperçu Google (titre, adresse, description) mis à jour pendant la saisie
document.querySelectorAll('[data-seo-preview]').forEach((preview) => {
    const form = preview.closest('form');
    const field = (name) => form.querySelector(`[name="${name}"]`);
    const title = field('meta_title');
    const desc = field('meta_description');
    const srcTitle = field(preview.dataset.titleSource);
    const srcDesc = field(preview.dataset.descSource);
    const slug = form.querySelector('[data-seo-slug]');
    const update = () => {
        preview.querySelector('[data-seo-title]').textContent = title?.value || srcTitle?.value || 'Titre de la page';
        preview.querySelector('[data-seo-desc]').textContent = desc?.value || srcDesc?.value || 'Description de la page…';
        const url = preview.querySelector('[data-seo-url]');
        if (url && slug) url.textContent = slug.value || '…';
    };
    [title, desc, srcTitle, srcDesc, slug].forEach((el) => el?.addEventListener('input', update));
    update();
});

// Page Référencement : aperçus Google / WhatsApp mis à jour pendant la saisie
document.querySelectorAll('[data-seo-live]').forEach((field) => {
    const outs = document.querySelectorAll(`[data-seo-out="${field.dataset.seoLive}"]`);
    const update = () => outs.forEach((o) => { o.textContent = field.value || '…'; });
    field.addEventListener('input', update);
    update();
});
document.querySelector('input[name="og_image_file"]')?.addEventListener('change', (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    document.querySelectorAll('[data-seo-out-img]').forEach((img) => { img.src = URL.createObjectURL(file); img.hidden = false; });
});

// Listes : recherche instantanée + filtres en pastilles
document.querySelectorAll('[data-list-tools]').forEach((tools) => {
    const search = tools.querySelector('[data-list-search]');
    const chips = tools.querySelectorAll('[data-list-filter]');
    const scope = tools.parentElement;
    const items = scope.querySelectorAll('[data-search]');
    const empty = scope.querySelector('[data-list-empty]');
    let filter = chips[0]?.dataset.listFilter ?? '';
    const norm = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const apply = () => {
        const q = norm(search?.value.trim() ?? '');
        let shown = 0;
        items.forEach((el) => {
            const okText = !q || norm(el.dataset.search).includes(q);
            const okFilter = !filter || (el.dataset.filter ?? '').split(' ').includes(filter);
            el.hidden = !(okText && okFilter);
            if (!el.hidden) shown++;
        });
        // Groupes (ex. FAQ par pôle) : masqués s'ils n'ont plus d'élément visible
        scope.querySelectorAll('[data-list-group]').forEach((g) => { g.hidden = !g.querySelector('[data-search]:not([hidden])'); });
        if (empty) empty.hidden = shown > 0;
    };
    search?.addEventListener('input', apply);
    chips.forEach((chip) => chip.addEventListener('click', () => {
        filter = chip.dataset.listFilter;
        chips.forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
        apply();
    }));
    // Filtre présélectionné par l'adresse (ex. FAQ d'un pôle)
    const pre = scope.querySelector('[data-preselect-filter]')?.dataset.preselectFilter;
    [...chips].find((c) => c.dataset.listFilter === pre)?.click();
});

// Article : la date de programmation n'apparaît que pour « Programmer »
document.querySelectorAll('[data-status-radio]').forEach((radio) => radio.addEventListener('change', () => {
    document.querySelectorAll('[data-show-if-status]').forEach((el) => { el.hidden = el.dataset.showIfStatus !== radio.value; });
}));

// Éditeur d'article : barre de mise en forme (Markdown) + nombre de mots
document.querySelectorAll('[data-md-editor]').forEach((editor) => {
    const area = editor.querySelector('[data-md-target]');
    const words = editor.querySelector('[data-md-words]');
    const countWords = () => {
        const n = (area.value.match(/[\p{L}\p{N}']+/gu) || []).length;
        if (words) words.textContent = n + ' mot' + (n > 1 ? 's' : '') + ' · ' + Math.max(1, Math.round(n / 200)) + ' min';
    };
    const lineStart = (pos) => area.value.lastIndexOf('\n', pos - 1) + 1;
    const replace = (start, end, text, selStart, selEnd) => {
        area.setRangeText(text, start, end, 'end');
        area.focus();
        if (selStart !== undefined) area.setSelectionRange(selStart, selEnd);
        area.dispatchEvent(new Event('input', { bubbles: true }));
    };
    editor.querySelectorAll('[data-md]').forEach((btn) => btn.addEventListener('click', () => {
        const { selectionStart: s, selectionEnd: e } = area;
        const sel = area.value.slice(s, e);
        const cmd = btn.dataset.md;
        if (cmd === 'bold' || cmd === 'italic') {
            const mark = cmd === 'bold' ? '**' : '*';
            const text = sel || (cmd === 'bold' ? 'texte en gras' : 'texte en italique');
            replace(s, e, mark + text + mark, s + mark.length, s + mark.length + text.length);
        } else if (cmd === 'link') {
            const text = sel || 'texte du lien';
            replace(s, e, '[' + text + '](https://)', s + text.length + 3, s + text.length + 11);
        } else {
            // Préfixe de ligne(s) : ## , ### , - , 1. , >
            const prefix = { h2: '## ', h3: '### ', ul: '- ', ol: '1. ', quote: '> ' }[cmd];
            const from = lineStart(s);
            const block = area.value.slice(from, e);
            const lines = block.split('\n').map((l, i) => (cmd === 'ol' ? (i + 1) + '. ' : prefix) + l.replace(/^(#{2,3} |- |\d+\. |> )/, ''));
            const out = lines.join('\n');
            replace(from, e, out, from + out.length, from + out.length);
        }
    }));
    area.addEventListener('input', countWords);
    countWords();
});

// Aperçu en direct (témoignage) : textes et étoiles suivent la saisie
document.querySelectorAll('form[data-dirty-form]').forEach((form) => {
    const live = form.querySelectorAll('[data-live-text]');
    if (live.length) {
        form.addEventListener('input', () => live.forEach((el) => {
            const field = form.querySelector(`[name="${el.dataset.liveText}"]`);
            if (field) el.textContent = field.value.trim() || el.dataset.default;
        }));
        // Initiales de l'avatar (quand il n'y a pas de logo)
        const avatar = form.querySelector('[data-preview-avatar]');
        const name = form.querySelector('[name="name"]');
        name?.addEventListener('input', () => {
            if (!avatar || avatar.querySelector('img')) return;
            avatar.textContent = name.value.trim().split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0].toUpperCase()).join('') || '?';
        });
    }
    const stars = form.querySelector('[data-star-input]');
    if (stars) {
        const paint = (n) => {
            stars.querySelectorAll('[data-star]').forEach((s) => {
                const on = Number(s.dataset.star) <= n;
                s.classList.toggle('text-accent-500', on);
                s.classList.toggle('text-slate-200', !on);
            });
            form.querySelectorAll('[data-preview-stars] svg').forEach((s, i) => s.classList.toggle('text-slate-200', i >= n));
        };
        stars.addEventListener('change', (e) => paint(Number(e.target.value) || 0));
    }
});

// Bouton « Copier » (téléphone, e-mail…)
document.querySelectorAll('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(btn.dataset.copy); } catch (e) { return; }
    const original = btn.innerHTML;
    btn.innerHTML = '<span class="text-[10px] font-semibold text-green-600">Copié</span>';
    setTimeout(() => { btn.innerHTML = original; }, 1500);
}));

// Photo dans une liste éditable (ex. cartes « Pour qui ? ») : aperçu dans la même carte
document.addEventListener('change', (e) => {
    const input = e.target.closest('[data-item-file]');
    const file = input?.files?.[0];
    if (!file) return;
    const img = input.closest('label')?.querySelector('[data-item-preview]');
    if (img) { img.src = URL.createObjectURL(file); img.hidden = false; }
});

// Utilisateurs : aperçu des droits du rôle choisi ; photo ronde
document.querySelectorAll('[data-role-preview]').forEach((box) => {
    const data = JSON.parse(box.querySelector('[data-role-data]').textContent);
    const body = box.querySelector('[data-preview-body]');
    const esc = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const render = (id) => {
        const role = data[id];
        if (!role) { body.innerHTML = '<p class="text-sm text-slate-500">Choisissez un rôle.</p>'; return; }
        if (role.all) {
            body.innerHTML = '<p class="sm:col-span-2 flex items-center gap-3 rounded-2xl bg-accent-50 p-4 text-sm text-accent-800"><strong>Tout le back-office</strong>, y compris les utilisateurs, les rôles et le journal.</p>';
            return;
        }
        const cats = Object.entries(role.cats);
        body.innerHTML = cats.length
            ? cats.map(([cat, perms]) => '<div class="rounded-2xl border border-slate-200 p-4"><p class="text-sm font-semibold text-ink">' + esc(cat) + '</p><ul class="mt-2 space-y-1">'
                + perms.map((p) => '<li class="flex items-center gap-2 text-sm text-slate-600"><span class="size-1.5 rounded-full bg-green-500"></span>' + esc(p) + '</li>').join('') + '</ul></div>').join('')
            : '<p class="sm:col-span-2 rounded-2xl bg-amber-50 p-4 text-sm text-amber-800">Ce rôle n\'a encore aucune permission : la personne ne verra que le tableau de bord.</p>';
    };
    const form = box.closest('form');
    form.querySelectorAll('[data-role-choice]').forEach((radio) => radio.addEventListener('change', () => render(radio.value)));
    render(form.querySelector('[data-role-choice]:checked')?.value);
});
document.querySelectorAll('[data-avatar-input]').forEach((input) => input.addEventListener('change', () => {
    input.closest('label')?.querySelector('[data-avatar-placeholder]')?.setAttribute('hidden', '');
}));

// Rôles : grille des permissions (compteur, « tout » par catégorie, copie d'un rôle, recherche, couleur)
document.querySelectorAll('[data-role-form]').forEach((form) => {
    const perms = [...form.querySelectorAll('[data-perm]')];
    const count = form.querySelector('[data-perm-count]');
    const bar = form.querySelector('[data-count-bar]');
    const groups = [...form.querySelectorAll('[data-perm-group]')];
    const refresh = () => {
        const on = perms.filter((p) => p.checked).length;
        if (count) count.textContent = on;
        if (bar) bar.style.width = (perms.length ? Math.round((100 * on) / perms.length) : 0) + '%';
        groups.forEach((g) => {
            const boxes = [...g.querySelectorAll('[data-perm]')];
            const n = boxes.filter((b) => b.checked).length;
            const toggle = g.querySelector('[data-group-toggle]');
            toggle.checked = n === boxes.length && n > 0;
            toggle.indeterminate = n > 0 && n < boxes.length;
            const label = g.querySelector('[data-group-count]');
            if (label) label.textContent = n + ' / ' + boxes.length;
        });
    };
    const setAll = (boxes, value) => { boxes.forEach((b) => { b.checked = value; }); refresh(); form.dispatchEvent(new Event('change', { bubbles: true })); };

    perms.forEach((p) => p.addEventListener('change', refresh));
    groups.forEach((g) => g.querySelector('[data-group-toggle]').addEventListener('change', (e) => setAll([...g.querySelectorAll('[data-perm]')], e.target.checked)));
    form.querySelector('[data-check-all]')?.addEventListener('click', () => setAll(perms, true));
    form.querySelector('[data-uncheck-all]')?.addEventListener('click', () => setAll(perms, false));
    form.querySelector('[data-copy-role]')?.addEventListener('change', (e) => {
        if (!e.target.value && e.target.value !== '') return;
        const wanted = e.target.value.split(',').filter(Boolean);
        perms.forEach((p) => { p.checked = wanted.includes(p.value); });
        refresh();
        form.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // Recherche
    const search = form.querySelector('[data-perm-search]');
    const empty = form.querySelector('[data-perm-empty]');
    search?.addEventListener('input', () => {
        const q = search.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
        let shown = 0;
        groups.forEach((g) => {
            let visible = 0;
            g.querySelectorAll('[data-perm-item]').forEach((li) => {
                const ok = !q || li.dataset.search.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').includes(q);
                li.hidden = !ok;
                if (ok) visible++;
            });
            g.hidden = visible === 0;
            shown += visible;
        });
        if (empty) empty.hidden = shown > 0;
    });

    // Couleur : la barre du haut suit le choix
    const colorBar = form.querySelector('[data-color-bar]');
    form.querySelectorAll('[data-color-choice]').forEach((radio) => radio.addEventListener('change', () => {
        colorBar.className = colorBar.className.replace(/bg-[a-z]+-\d{3}/g, '').trim() + ' ' + radio.dataset.solid;
    }));
    refresh();
});

// Journal : une ligne sans détail ne s'ouvre pas
document.querySelectorAll('details[data-static] > summary').forEach((s) => s.addEventListener('click', (e) => e.preventDefault()));

// ─── Notifications (cloche) : panneau, compteur, mise à jour automatique, alertes ───
(() => {
    const panel = document.querySelector('[data-notif-panel]');
    if (!panel) return;
    const overlay = document.querySelector('[data-notif-overlay]');
    const list = panel.querySelector('[data-notif-list]');
    const toasts = document.querySelector('[data-notif-toasts]');
    const counters = document.querySelectorAll('[data-notif-count]');
    const countLabel = panel.querySelector('[data-notif-count-label]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (t) => String(t ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const icon = (name) => document.querySelector(`template[data-notif-icon="${name}"]`)?.innerHTML
        || document.querySelector('template[data-notif-icon="bell"]')?.innerHTML || '';
    let known = null; // identifiants déjà vus (pour les alertes)

    const setCount = (n) => {
        counters.forEach((c) => { c.hidden = n === 0; c.textContent = n > 99 ? '99+' : n; });
        if (countLabel) { countLabel.hidden = n === 0; countLabel.textContent = n; }
        document.title = document.title.replace(/^\(\d+\+?\) /, '');
        if (n > 0) document.title = '(' + (n > 99 ? '99+' : n) + ') ' + document.title;
    };

    const row = (n) => `<a href="${n.url}" class="flex gap-3 px-5 py-3.5 transition hover:bg-slate-50 ${n.unread ? 'bg-brand-50/40' : ''}">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl ${n.tone}">${icon(n.icon)}</span>
            <span class="min-w-0 flex-1">
                <span class="flex items-start justify-between gap-2"><span class="text-sm ${n.unread ? 'font-semibold text-ink' : 'font-medium text-slate-700'}">${esc(n.title)}</span>
                ${n.unread ? '<span class="mt-1.5 size-2 shrink-0 rounded-full bg-accent-500"></span>' : ''}</span>
                ${n.body ? `<span class="mt-0.5 block truncate text-xs text-slate-500">${esc(n.body)}</span>` : ''}
                <span class="mt-1 block text-[11px] text-slate-400">${esc(n.label)} · ${esc(n.ago)}</span>
            </span></a>`;

    const render = (items) => {
        list.innerHTML = items.length
            ? items.map(row).join('')
            : '<div class="flex flex-col items-center px-6 py-12 text-center"><span class="flex size-12 items-center justify-center rounded-full bg-green-50 text-green-600">' + icon('check') + '</span><p class="mt-3 text-sm font-medium text-ink">Aucune notification</p><p class="text-xs text-slate-500">Les nouveautés apparaîtront ici.</p></div>';
    };

    const toast = (n) => {
        const el = document.createElement('a');
        el.href = n.url;
        el.className = 'pointer-events-auto flex gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl transition duration-300 translate-y-2 opacity-0';
        el.innerHTML = `<span class="flex size-10 shrink-0 items-center justify-center rounded-xl ${n.tone}">${icon(n.icon)}</span><span class="min-w-0"><span class="block text-sm font-semibold text-ink">${esc(n.title)}</span>${n.body ? `<span class="block truncate text-xs text-slate-500">${esc(n.body)}</span>` : ''}</span>`;
        toasts.appendChild(el);
        requestAnimationFrame(() => el.classList.remove('translate-y-2', 'opacity-0'));
        setTimeout(() => { el.classList.add('opacity-0'); setTimeout(() => el.remove(), 300); }, 7000);
    };

    const refresh = async () => {
        try {
            const res = await fetch(panel.dataset.feed, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            setCount(data.unread);
            render(data.items);
            if (known) data.items.filter((n) => n.unread && !known.has(n.id)).slice(0, 3).forEach(toast);
            known = new Set(data.items.map((n) => n.id));
        } catch (e) { /* réseau indisponible : on réessaiera */ }
    };

    const open = (show) => {
        panel.hidden = !show;
        overlay.hidden = !show;
        if (show) refresh();
    };
    document.querySelectorAll('[data-notif-bell]').forEach((b) => b.addEventListener('click', () => open(panel.hidden)));
    overlay.addEventListener('click', () => open(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) open(false); });

    panel.querySelector('[data-notif-read-all]').addEventListener('click', async () => {
        await fetch(panel.dataset.readAll, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } }).catch(() => {});
        refresh();
    });

    refresh();
    // Vérifie les nouveautés toutes les 45 s quand l'onglet est affiché
    setInterval(() => { if (document.visibilityState === 'visible') refresh(); }, 45000);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') refresh(); });
})();

// ─── Menu du profil (barre du haut) : fermeture au clic extérieur / Échap ───
(() => {
    const menu = document.querySelector('[data-user-menu]');
    if (!menu) return;
    document.addEventListener('click', (e) => { if (menu.open && !menu.contains(e.target)) menu.open = false; });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') menu.open = false; });
    document.querySelectorAll('[data-notif-bell]').forEach((b) => b.addEventListener('click', () => { menu.open = false; }));
})();

// ─── Confirmation avant déconnexion ───
(() => {
    const modal = document.querySelector('[data-logout-modal]');
    if (!modal) return;
    const cancel = modal.querySelector('[data-logout-cancel]');
    const confirmBtn = modal.querySelector('[data-logout-confirm]');
    let form = null;
    const close = () => { modal.hidden = true; form = null; };
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (!(f instanceof HTMLFormElement) || !f.hasAttribute('data-logout') || f.dataset.confirmed) return;
        e.preventDefault();
        form = f;
        confirmBtn.disabled = false;
        document.querySelector('[data-user-menu]')?.removeAttribute('open');
        modal.hidden = false;
        cancel.focus();
    }, true);
    cancel.addEventListener('click', close);
    modal.addEventListener('click', (e) => { if (!modal.querySelector('[data-logout-box]').contains(e.target)) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) close(); });
    confirmBtn.addEventListener('click', () => {
        if (!form) return;
        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Déconnexion…';
        form.dataset.confirmed = '1';
        form.submit();
    });
})();

// Médiathèque : envoi dès que des images sont choisies (ou déposées)
document.querySelectorAll('input[type="file"][data-autosubmit]').forEach((input) => input.addEventListener('change', () => {
    if (!input.files.length) return;
    input.form.querySelector('[data-upload-progress]')?.removeAttribute('hidden');
    input.form.requestSubmit();
}));

// Bouton « Image » des textes (articles, réalisations, modèles) : choisir ou envoyer une image, puis l'insérer au curseur
const mediaPicker = document.querySelector('dialog[data-media-picker]');
if (mediaPicker) {
    const grid = mediaPicker.querySelector('[data-media-grid]');
    const tpl = mediaPicker.querySelector('template[data-media-card]');
    const status = mediaPicker.querySelector('[data-media-status]');
    const alt = mediaPicker.querySelector('[data-media-alt]');
    const insert = mediaPicker.querySelector('[data-media-insert]');
    const upload = mediaPicker.querySelector('[data-media-upload]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    let target = null;
    let chosen = null;
    let loaded = false;

    const choose = (img, el) => {
        chosen = img;
        grid.querySelectorAll('[aria-pressed]').forEach((b) => b.setAttribute('aria-pressed', String(b === el)));
        insert.disabled = false;
        alt.focus();
    };
    const card = (img) => {
        const el = tpl.content.firstElementChild.cloneNode(true);
        el.querySelector('img').src = img.src;
        el.querySelector('[data-folder]').textContent = img.folder;
        el.title = img.name;
        el.addEventListener('click', () => choose(img, el));
        return el;
    };
    const load = async () => {
        status.textContent = 'Chargement des images…';
        try {
            const res = await fetch(mediaPicker.dataset.url, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error();
            const list = await res.json();
            grid.replaceChildren(...list.map(card));
            status.textContent = list.length ? 'Choisissez une image :' : 'Aucune image pour l\'instant : envoyez-en une.';
            loaded = true;
        } catch (e) {
            status.textContent = 'Impossible de charger les images. Réessayez.';
        }
    };
    const doInsert = () => {
        if (!chosen || !target) return;
        const text = alt.value.trim().replace(/[[\]]/g, '');
        const s = target.selectionStart;
        const before = target.value.slice(0, s);
        // L'image sur sa propre ligne, séparée du texte autour
        const gap = !before ? '' : before.endsWith('\n\n') ? '' : before.endsWith('\n') ? '\n' : '\n\n';
        target.setRangeText(gap + '![' + text + '](' + chosen.src + ')\n\n', s, target.selectionEnd, 'end');
        target.focus();
        target.dispatchEvent(new Event('input', { bubbles: true }));
        mediaPicker.close();
    };

    document.querySelectorAll('[data-media-open]').forEach((btn) => btn.addEventListener('click', () => {
        target = btn.closest('form')?.querySelector(`textarea[name="${btn.dataset.mediaOpen}"]`);
        chosen = null;
        insert.disabled = true;
        alt.value = '';
        grid.querySelectorAll('[aria-pressed]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
        mediaPicker.showModal();
        if (!loaded) load();
    }));
    upload.addEventListener('change', async () => {
        const file = upload.files[0];
        if (!file) return;
        const body = new FormData();
        body.append('files[]', file);
        status.textContent = 'Envoi en cours…';
        try {
            const res = await fetch(mediaPicker.dataset.storeUrl, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                status.textContent = Object.values(data.errors ?? {}).flat()[0] ?? 'Envoi impossible. Réessayez.';
                return;
            }
            const cards = data.map(card);
            grid.prepend(...cards);
            status.textContent = 'Image ajoutée à la médiathèque. Ajoutez une description puis insérez-la.';
            if (cards[0]) choose(data[0], cards[0]);
        } catch (e) {
            status.textContent = 'Envoi impossible. Vérifiez la connexion.';
        } finally {
            upload.value = '';
        }
    });
    insert.addEventListener('click', doInsert);
    // Entrée dans la description : insérer (et surtout ne pas envoyer le formulaire de la page)
    alt.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); doInsert(); } });
    mediaPicker.querySelectorAll('[data-media-close]').forEach((b) => b.addEventListener('click', () => mediaPicker.close()));
    mediaPicker.addEventListener('click', (e) => { if (e.target === mediaPicker) mediaPicker.close(); });
}

// ─── Devis : lignes de prestations (ajout, suppression, totaux en direct) ───
(() => {
    const list = document.querySelector('[data-estimate-lines]');
    const template = document.querySelector('[data-estimate-template]');
    if (!list || !template) return;
    const totalEl = document.querySelector('[data-estimate-total]');
    const money = (v) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(v)) + ' F CFA';
    const num = (v) => parseFloat(String(v).replace(/[\s  ]/g, '').replace(',', '.')) || 0;
    let next = list.querySelectorAll('[data-estimate-line]').length;

    const refresh = () => {
        let total = 0;
        const rows = list.querySelectorAll('[data-estimate-line]');
        rows.forEach((row) => {
            const amount = num(row.querySelector('[data-qty]').value) * num(row.querySelector('[data-price]').value);
            row.querySelector('[data-line-total]').textContent = money(amount);
            total += amount;
            row.querySelector('[data-estimate-remove]').hidden = rows.length === 1;
        });
        totalEl.textContent = money(total);
    };

    document.querySelector('[data-estimate-add]').addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__i__', String(next++));
        list.insertAdjacentHTML('beforeend', html);
        refresh();
        list.lastElementChild.querySelector('input').focus();
        list.closest('form')?.dispatchEvent(new Event('input', { bubbles: true }));
    });
    list.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-estimate-remove]');
        if (!btn) return;
        btn.closest('[data-estimate-line]').remove();
        refresh();
        list.closest('form')?.dispatchEvent(new Event('input', { bubbles: true }));
    });
    list.addEventListener('input', refresh);
    refresh();
})();
