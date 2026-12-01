<x-layouts.admin title="Catégories des publications">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.posts.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Publications</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">Catégories</h1>
        </div>
    </x-slot:header>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-3">
            @forelse ($categories as $c)
                <details class="card group">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 [&::-webkit-details-marker]:hidden">
                        <span>
                            <span class="block font-semibold text-ink">{{ $c->name }}</span>
                            <span class="block text-sm text-slate-500">/publications/categorie/{{ $c->slug }} · {{ $c->posts_count }} article(s)</span>
                        </span>
                        <span class="text-sm font-semibold text-brand-700 group-open:hidden">Modifier</span>
                    </summary>
                    <form method="POST" action="{{ route('admin.post-categories.update', $c) }}" class="space-y-4 border-t border-slate-100 p-5">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-[1fr_7rem]">
                            <label class="block"><span class="field-label">Nom</span><input name="name" class="field" value="{{ $c->name }}" required maxlength="80"></label>
                            <label class="block"><span class="field-label">Ordre</span><input name="position" type="number" class="field" value="{{ $c->position }}"></label>
                        </div>
                        <label class="block"><span class="field-label">Adresse</span><input name="slug" class="field" value="{{ $c->slug }}"></label>
                        <label class="block"><span class="field-label">Description <span class="font-normal text-slate-500">(introduction de la page de la catégorie)</span></span><textarea name="description" rows="2" class="field" maxlength="300">{{ $c->description }}</textarea></label>
                        <div class="flex items-center justify-between gap-3">
                            <button type="submit" class="btn-primary">Enregistrer</button>
                        </div>
                    </form>
                    <div class="flex justify-end px-5 pb-5">
                        <x-admin.delete-button :action="route('admin.post-categories.destroy', $c)" label="Supprimer" confirm="Supprimer cette catégorie ? Les articles sont conservés." />
                    </div>
                </details>
            @empty
                <div class="card p-10 text-center text-slate-500">Aucune catégorie.</div>
            @endforelse
        </div>

        <form method="POST" action="{{ route('admin.post-categories.store') }}" class="card space-y-4 self-start p-5 sm:p-6">
            @csrf
            <h2 class="font-semibold">Nouvelle catégorie</h2>
            <label class="block"><span class="field-label">Nom *</span><input name="name" class="field" required maxlength="80" value="{{ old('name') }}" placeholder="Ex. : Conseils Excel"></label>
            <label class="block"><span class="field-label">Description</span><textarea name="description" rows="2" class="field" maxlength="300">{{ old('description') }}</textarea></label>
            <input type="hidden" name="position" value="{{ $categories->count() }}">
            <button type="submit" class="btn-accent w-full">Ajouter</button>
        </form>
    </div>
</x-layouts.admin>
