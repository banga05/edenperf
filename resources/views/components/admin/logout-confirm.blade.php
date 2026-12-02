{{-- Confirmation avant déconnexion : intercepte les formulaires [data-logout] --}}
<div data-logout-modal hidden class="fixed inset-0 z-[80] flex items-center justify-center bg-brand-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="logout-title">
    <div class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl" data-logout-box>
        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-red-50 text-red-600 ring-8 ring-red-50/50">
            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </span>
        <h2 id="logout-title" class="mt-4 text-lg font-semibold text-ink">Se déconnecter ?</h2>
        <p class="mt-1.5 text-sm text-slate-500">
            @auth Session de <strong class="text-slate-700">{{ auth()->user()->name }}</strong>. @endauth
            Il faudra saisir à nouveau votre e-mail et votre mot de passe pour revenir.
        </p>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" data-logout-cancel class="btn border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">Rester connecté</button>
            <button type="button" data-logout-confirm class="btn bg-red-600 text-white hover:bg-red-700">Se déconnecter</button>
        </div>
    </div>
</div>
