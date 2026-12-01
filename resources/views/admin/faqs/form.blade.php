@php $editing = $faq->exists; @endphp
<x-layouts.admin :title="$editing ? 'Modifier une question' : 'Nouvelle question'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.faqs.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Questions fréquentes</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier la question' : 'Nouvelle question' }}</h1>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ $editing ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="grid max-w-6xl gap-6 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Question et réponse" icon="chat" intro="Formulez la question comme un client la poserait.">
                <label class="block"><span class="field-label">Question *</span>
                    <input name="question" class="field !text-base font-semibold" value="{{ old('question', $faq->question) }}" required maxlength="255" placeholder="Ex. : Combien coûte un site vitrine ?">
                    @error('question') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="field-label">Réponse *</span>
                    <textarea name="answer" rows="7" class="field !leading-relaxed" required maxlength="5000" data-count="500" placeholder="Une réponse claire et courte. Terminez si besoin par une invitation à demander un devis.">{{ old('answer', $faq->answer) }}</textarea>
                    @error('answer') <span class="field-error block">{{ $message }}</span> @enderror</label>
            </x-admin.section>

            {{-- Aperçu --}}
            <div class="rounded-3xl bg-slate-200/60 p-5 sm:p-8">
                <p class="mb-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Aperçu sur le site</p>
                <div class="rounded-2xl bg-white p-5 shadow-xl shadow-brand-950/5">
                    <p class="flex items-start justify-between gap-4 font-semibold text-ink"><span data-live-text="question" data-default="Votre question">{{ old('question', $faq->question) ?: 'Votre question' }}</span><span class="text-brand-600">−</span></p>
                    <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-600" data-live-text="answer" data-default="La réponse s'affichera ici.">{{ old('answer', $faq->answer) ?: 'La réponse s\'affichera ici.' }}</p>
                </div>
            </div>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Affichage" icon="eye">
                <x-admin.toggle name="is_published" :checked="(bool) old('is_published', $faq->is_published)" label="Visible sur le site" />
                <fieldset>
                    <legend class="field-label">Afficher sur</legend>
                    <div class="space-y-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                            <input type="radio" name="pole" value="" @checked(! old('pole', $faq->pole)) class="size-4 accent-brand-700">
                            <x-icon name="layout" class="size-4 text-slate-400" /> Accueil et Contact <span class="text-xs text-slate-500">(générale)</span>
                        </label>
                        @foreach (\App\Support\Poles::all() as $key => $p)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="radio" name="pole" value="{{ $key }}" @checked(old('pole', $faq->pole) === $key) class="size-4 accent-brand-700">
                                <x-icon :name="$p['icon'] ?? 'cube'" class="size-4 text-slate-400" /> {{ $p['name'] }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="block"><span class="field-label">Ordre d'affichage</span>
                    <input name="position" type="number" inputmode="numeric" class="field" value="{{ old('position', $faq->position ?? 0) }}">
                    <span class="mt-1.5 block text-xs text-slate-500">Le plus petit nombre s'affiche en premier.</span></label>
            </x-admin.section>
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer' : 'Ajouter la question'" :back="route('admin.faqs.index')" />
    </form>

    @if ($editing)
        <div class="mt-10 mb-24 flex max-w-6xl flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-red-800">Supprimer la question</p>
                <p class="text-sm text-red-700/80">Pour la retirer du site sans la perdre, désactivez « Visible sur le site ».</p>
            </div>
            <x-admin.delete-button :action="route('admin.faqs.destroy', $faq)" label="Supprimer" />
        </div>
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
