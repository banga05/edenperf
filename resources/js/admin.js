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
