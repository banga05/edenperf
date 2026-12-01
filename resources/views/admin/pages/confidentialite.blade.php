<x-layouts.admin :title="$def['title']">
    <x-slot:header><x-admin.page-header :def="$def" /></x-slot:header>
    <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="card max-w-4xl space-y-5 p-5 sm:p-7" data-once>
        @csrf
        @method('PUT')
        <label class="block">
            <span class="field-label">Texte de la page</span>
            <textarea name="body" rows="24" class="field font-mono !text-sm" maxlength="30000" required>{{ old('body', $values['body'] ?? '') }}</textarea>
        </label>
        <div class="rounded-2xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
            <p><strong>Mise en forme :</strong> <code>## Titre</code> sur une ligne · <code>- élément</code> pour une liste · <code>**gras**</code>.</p>
            <p class="mt-1"><strong>Remplacés automatiquement</strong> par les valeurs des Paramètres : <code>{raison_sociale}</code> <code>{adresse}</code> <code>{ville}</code> <code>{pays}</code> <code>{rccm}</code> <code>{ninea}</code> <code>{telephone}</code> <code>{email}</code></p>
        </div>
        <button type="submit" class="btn-primary !py-3.5 sm:!px-8">Enregistrer</button>
    </form>
</x-layouts.admin>
