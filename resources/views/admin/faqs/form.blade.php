@php $editing = $faq->exists; @endphp
<x-layouts.admin :title="$editing ? 'Modifier une question' : 'Nouvelle question'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.faqs.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Questions fréquentes</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier la question' : 'Nouvelle question' }}</h1>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="card max-w-3xl space-y-5 p-5 sm:p-7" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div>
            <label for="question" class="field-label">Question *</label>
            <input id="question" name="question" class="field" value="{{ old('question', $faq->question) }}" required maxlength="255">
        </div>
        <div>
            <label for="answer" class="field-label">Réponse *</label>
            <textarea id="answer" name="answer" rows="6" class="field" required maxlength="5000">{{ old('answer', $faq->answer) }}</textarea>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="pole" class="field-label">Afficher sur</label>
                <select id="pole" name="pole" class="field">
                    <option value="">Accueil et Contact (générale)</option>
                    @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $faq->pole) === $key)>Page {{ $p['name'] }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="position" class="field-label">Ordre d'affichage</label>
                <input id="position" name="position" type="number" inputmode="numeric" class="field" value="{{ old('position', $faq->position ?? 0) }}">
            </div>
        </div>
        <x-admin.toggle name="is_published" :checked="old('is_published', $faq->is_published)" label="Visible sur le site" />
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
            <button type="submit" class="btn-primary !py-3.5 sm:!px-8">{{ $editing ? 'Enregistrer' : 'Ajouter la question' }}</button>
        </div>
    </form>

    @if ($editing)
        <div class="mt-6 flex max-w-3xl justify-end">
            <x-admin.delete-button :action="route('admin.faqs.destroy', $faq)" label="Supprimer la question" />
        </div>
    @endif
</x-layouts.admin>
