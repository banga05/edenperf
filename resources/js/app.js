// Menu mobile
const toggle = document.querySelector('[data-menu-toggle]');
const menu = document.getElementById('mobile-menu');
if (toggle && menu) {
    toggle.addEventListener('click', () => {
        const open = menu.hidden;
        menu.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.querySelector('[data-icon-open]')?.toggleAttribute('hidden', open);
        toggle.querySelector('[data-icon-close]')?.toggleAttribute('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open);
    });
    menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => {
        if (!menu.hidden) toggle.click();
    }));
}

// Ombre de l'en-tête au défilement
const header = document.querySelector('[data-header]');
if (header) {
    const onScroll = () => header.classList.toggle('shadow-md', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

// Formulaires : horodatage anti-robot, anti double envoi, retour sur les erreurs
document.querySelectorAll('form[data-quote-form]').forEach((form) => {
    const ts = form.querySelector('input[name="_ts"]');
    if (ts) ts.value = Math.floor(Date.now() / 1000);

    form.addEventListener('submit', () => {
        const btn = form.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.querySelector('[data-label]')?.replaceChildren('Envoi en cours…');
        }
    });

    if (form.hasAttribute('data-has-errors')) {
        form.scrollIntoView({ block: 'start' });
        form.querySelector('[aria-invalid="true"]')?.focus({ preventScroll: true });
    }
});

// Apparition douce des sections
const reveals = document.querySelectorAll('.reveal');
if ('IntersectionObserver' in window && reveals.length) {
    const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (e.isIntersecting) {
                e.target.classList.add('is-visible');
                io.unobserve(e.target);
            }
        });
    }, { rootMargin: '0px 0px -10% 0px' });
    reveals.forEach((el) => io.observe(el));
} else {
    reveals.forEach((el) => el.classList.add('is-visible'));
}

// Bouton WhatsApp flottant : masqué quand un bouton d'envoi de formulaire est visible (évite qu'il le cache sur téléphone)
const floatingWa = document.querySelector('[data-floating-wa]');
const submits = document.querySelectorAll('form[data-quote-form] button[type="submit"]');
if (floatingWa && submits.length && 'IntersectionObserver' in window) {
    const visible = new Set();
    const io2 = new IntersectionObserver((entries) => {
        entries.forEach((e) => (e.isIntersecting ? visible.add(e.target) : visible.delete(e.target)));
        floatingWa.toggleAttribute('data-hidden', visible.size > 0);
    });
    submits.forEach((b) => io2.observe(b));
}
