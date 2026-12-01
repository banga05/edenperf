@php
    $editing = $post->exists;
    $status = old('status', $post->exists ? $post->status() : 'brouillon');
    $publishDate = old('publish_date', $post->published_at?->timezone('Africa/Dakar')->format('Y-m-d\TH:i') ?? now('Africa/Dakar')->addDay()->setTime(8, 0)->format('Y-m-d\TH:i'));
@endphp
<x-layouts.admin :title="$editing ? $post->title : 'Nouvel article'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.posts.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Publications</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier l\'article' : 'Nouvel article' }}</h1>
        </div>
        @if ($editing && $post->isPublished())
            <a href="{{ route('blog.show', $post) }}" target="_blank" class="btn-outline">Voir l'article <x-icon name="external" class="size-4" /></a>
        @endif
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="grid gap-6 lg:grid-cols-[1fr_22rem]" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <section class="card space-y-5 p-5 sm:p-7">
                <label class="block">
                    <span class="field-label">Titre *</span>
                    <input name="title" class="field !text-lg font-semibold" value="{{ old('title', $post->title) }}" required maxlength="200" placeholder="Ex. : 5 indicateurs à suivre chaque mois dans votre PME">
                </label>
                <x-admin.text name="excerpt" label="Résumé" help="2 phrases, affiché sous le titre et dans les listes" :value="$post->excerpt" :max="400" :rows="2" required />
                <label class="block">
                    <span class="field-label">Texte de l'article *</span>
                    <textarea name="body" rows="26" class="field font-mono !text-sm !leading-relaxed" required maxlength="100000">{{ old('body', $post->body) }}</textarea>
                </label>
                <details class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">
                    <summary class="cursor-pointer font-semibold text-ink">Aide à la mise en forme</summary>
                    <div class="mt-3 grid gap-x-6 gap-y-1.5 font-mono text-xs sm:grid-cols-2">
                        <span><b>## Intertitre</b> → partie (apparaît dans le sommaire)</span>
                        <span><b>### Sous-titre</b></span>
                        <span><b>**gras**</b> · <b>*italique*</b></span>
                        <span><b>- élément</b> → liste à puces</span>
                        <span><b>1. élément</b> → liste numérotée</span>
                        <span><b>&gt; texte</b> → citation mise en valeur</span>
                        <span><b>[texte](https://…)</b> → lien</span>
                        <span>Ligne vide → nouveau paragraphe</span>
                    </div>
                </details>
            </section>

            <section class="card space-y-5 p-5 sm:p-7">
                <div>
                    <h2 class="text-lg font-semibold">Référencement Google</h2>
                    <p class="mt-1 text-sm text-slate-500">Facultatif : par défaut, le titre et le résumé sont utilisés.</p>
                </div>
                <x-admin.text name="meta_title" label="Titre pour Google" help="60 caractères conseillés" :value="$post->meta_title" />
                <x-admin.text name="meta_description" label="Description pour Google" help="155 caractères conseillés" :value="$post->meta_description" :max="300" :rows="2" />
                <label class="block">
                    <span class="field-label">Adresse de l'article</span>
                    <span class="flex items-center rounded-xl border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-4 focus-within:ring-brand-100">
                        <span class="pl-4 text-sm whitespace-nowrap text-slate-400">/publications/</span>
                        <input name="slug" class="w-full rounded-r-xl border-0 bg-transparent py-3 pr-4 pl-0.5 text-base focus:ring-0 focus:outline-none sm:text-sm" value="{{ old('slug', $post->slug) }}" placeholder="créée à partir du titre">
                    </span>
                </label>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card space-y-4 p-5 sm:p-6">
                <h2 class="font-semibold">Publication</h2>
                @foreach (['brouillon' => ['Brouillon', 'Invisible sur le site'], 'publie' => $post->isPublished() ? ['En ligne', 'Publié le '.$post->published_at->timezone('Africa/Dakar')->translatedFormat('j F Y')] : ['Publier maintenant', 'Visible tout de suite'], 'programme' => ['Programmer', 'Publié automatiquement à la date choisie']] as $key => [$label, $help])
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="status" value="{{ $key }}" @checked($status === $key) class="mt-0.5 size-4 accent-brand-700">
                        <span><span class="block text-sm font-medium text-ink">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $help }}</span></span>
                    </label>
                @endforeach
                <label class="block">
                    <span class="field-label">Date de publication programmée <span class="font-normal text-slate-500">(heure de Dakar)</span></span>
                    <input type="datetime-local" name="publish_date" class="field" value="{{ $publishDate }}">
                </label>
                <x-admin.toggle name="is_featured" :checked="(bool) old('is_featured', $post->is_featured)" label="À la une" help="Mis en avant en tête de la page Publications." />
                <button type="submit" class="btn-primary w-full !py-3.5">{{ $editing ? 'Enregistrer' : 'Créer l\'article' }}</button>
            </section>

            <section class="card space-y-4 p-5 sm:p-6">
                <label class="block">
                    <span class="field-label">Catégorie</span>
                    <select name="post_category_id" class="field">
                        <option value="">Aucune</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) old('post_category_id', $post->post_category_id) === (string) $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    <a href="{{ route('admin.post-categories.index') }}" class="mt-1.5 inline-block text-xs font-semibold text-brand-700">Gérer les catégories</a>
                </label>
                <label class="block">
                    <span class="field-label">Service lié <span class="font-normal text-slate-500">(bouton de devis en fin d'article)</span></span>
                    <select name="pole" class="field">
                        <option value="">Aucun (contact général)</option>
                        @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $post->pole) === $key)>{{ $p['name'] }}</option>@endforeach
                    </select>
                </label>
            </section>

            <section class="card space-y-3 p-5 sm:p-6">
                <span class="field-label">Image de couverture</span>
                <img id="cover-preview" src="{{ $post->coverUrl() }}" alt="" @if (! $post->cover) hidden @endif class="aspect-[16/10] w-full rounded-xl border border-slate-200 object-cover">
                <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp" data-preview="cover-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                @if ($post->cover)<label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_cover" value="1" class="size-4 accent-red-600"> Retirer l'image</label>@endif
                <x-admin.text name="cover_alt" label="Description de l'image" :value="$post->cover_alt" :max="200" />
                <p class="text-xs text-slate-500">Paysage (16/10), 5 Mo maximum. Utilisée aussi pour le partage sur WhatsApp / Facebook.</p>
            </section>
        </div>
    </form>

    @if ($editing)
        <div class="mt-8 flex justify-end border-t border-slate-200 pt-6">
            <x-admin.delete-button :action="route('admin.posts.destroy', $post)" label="Supprimer l'article" />
        </div>
    @endif
</x-layouts.admin>
