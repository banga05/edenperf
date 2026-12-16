@php
    $editing = $post->exists;
    $status = old('status', $post->exists ? $post->status() : 'brouillon');
    $publishDate = old('publish_date', $post->published_at?->timezone('Africa/Dakar')->format('Y-m-d\TH:i') ?? now('Africa/Dakar')->addDay()->setTime(8, 0)->format('Y-m-d\TH:i'));
    $statuses = [
        'brouillon' => ['Brouillon', 'Invisible sur le site', 'pencil'],
        'publie' => $post->isPublished() ? ['En ligne', 'Publié le '.$post->published_at->timezone('Africa/Dakar')->translatedFormat('j F Y'), 'eye'] : ['Publier maintenant', 'Visible tout de suite', 'eye'],
        'programme' => ['Programmer', 'Mis en ligne automatiquement à la date choisie', 'calendar'],
    ];
@endphp
<x-layouts.admin :title="$editing ? $post->title : 'Nouvel article'">
    <x-slot:header>
        <div class="min-w-0">
            <a href="{{ route('admin.posts.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Publications</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier l\'article' : 'Nouvel article' }}</h1>
            @if ($editing)<p class="mt-1 text-sm text-slate-500">Modifié {{ $post->updated_at->diffForHumans() }} · {{ $post->readingTime() }} min de lecture</p>@endif
        </div>
        @if ($editing && $post->isPublished())
            <a href="{{ route('blog.show', $post) }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Voir l'article</a>
        @endif
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="grid gap-6 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <section class="card space-y-5 p-5 sm:p-7">
                <label class="block"><span class="sr-only">Titre *</span>
                    <input name="title" class="w-full border-0 bg-transparent p-0 font-display text-2xl font-semibold text-ink placeholder:text-slate-300 focus:ring-0 focus:outline-none sm:text-3xl" value="{{ old('title', $post->title) }}" required maxlength="200" placeholder="Titre de l'article…">
                    @error('title') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <label class="block border-t border-slate-100 pt-4"><span class="field-label">Résumé *</span>
                    <textarea name="excerpt" rows="2" class="field" required maxlength="400" data-count="200" placeholder="2 phrases qui donnent envie de lire : affichées sous le titre et dans les listes.">{{ old('excerpt', $post->excerpt) }}</textarea>
                    @error('excerpt') <span class="field-error block">{{ $message }}</span> @enderror</label>
            </section>

            <section class="card overflow-hidden" data-md-editor>
                <div class="flex flex-wrap items-center gap-1 border-b border-slate-100 bg-slate-50/80 px-3 py-2">
                    @foreach ([['h2', 'Intertitre', 'H2'], ['h3', 'Sous-titre', 'H3'], ['bold', 'Gras', 'G'], ['italic', 'Italique', 'I'], ['ul', 'Liste à puces', '•'], ['ol', 'Liste numérotée', '1.'], ['quote', 'Citation', '❝'], ['link', 'Lien', '🔗']] as [$cmd, $title, $text])
                        <button type="button" data-md="{{ $cmd }}" title="{{ $title }}" aria-label="{{ $title }}" class="flex h-9 min-w-9 items-center justify-center rounded-lg px-2 text-sm font-semibold text-slate-600 hover:bg-white hover:text-brand-700 hover:shadow-sm {{ $cmd === 'italic' ? 'italic' : '' }}">{{ $text }}</button>
                    @endforeach
                    <x-admin.media-insert compact />
                    <span class="ml-auto pr-1 text-xs text-slate-400" data-md-words></span>
                </div>
                <label class="block"><span class="sr-only">Texte de l'article *</span>
                    <textarea name="body" rows="24" data-md-target class="block w-full resize-y border-0 bg-white px-5 py-4 font-mono text-sm leading-relaxed text-slate-800 focus:ring-0 focus:outline-none sm:px-7" required maxlength="100000" placeholder="Commencez à écrire…&#10;&#10;## Première partie&#10;Votre texte…">{{ old('body', $post->body) }}</textarea></label>
                @error('body') <p class="field-error px-5 pb-3">{{ $message }}</p> @enderror
                <details class="border-t border-slate-100 px-5 py-3 text-sm text-slate-600 sm:px-7">
                    <summary class="cursor-pointer font-medium text-slate-700">Aide à la mise en forme</summary>
                    <div class="mt-3 grid gap-x-6 gap-y-1.5 pb-1 font-mono text-xs sm:grid-cols-2">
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

            <x-admin.seo :model="$post" :prefix="parse_url(url('/'), PHP_URL_HOST).'/publications/'" title-source="title" desc-source="excerpt">
                <x-admin.slug-field prefix="/publications/" :value="$post->slug" label="Adresse de l'article" />
            </x-admin.seo>
        </div>

        {{-- ═══ Colonne latérale ═══ --}}
        <div class="min-w-0 space-y-6">
            <x-admin.section title="Publication" icon="eye">
                <div class="space-y-2">
                    @foreach ($statuses as $key => [$label, $help, $icon])
                        <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 p-3.5 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                            <input type="radio" name="status" value="{{ $key }}" @checked($status === $key) class="peer sr-only" data-status-radio>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 peer-checked:bg-brand-950 peer-checked:text-white"><x-icon :name="$icon" class="size-4" /></span>
                            <span><span class="block text-sm font-semibold text-ink">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $help }}</span></span>
                        </label>
                    @endforeach
                </div>
                <label class="block" data-show-if-status="programme" @if ($status !== 'programme') hidden @endif>
                    <span class="field-label">Date et heure de mise en ligne <span class="font-normal text-slate-500">(Dakar)</span></span>
                    <input type="datetime-local" name="publish_date" class="field" value="{{ $publishDate }}">
                    @error('publish_date') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
                <x-admin.toggle name="is_featured" :checked="(bool) old('is_featured', $post->is_featured)" label="À la une" help="Mis en avant en tête de la page Publications." />
            </x-admin.section>

            <x-admin.section title="Classement" icon="layout" accent>
                <label class="block"><span class="field-label">Catégorie</span>
                    <select name="post_category_id" class="field">
                        <option value="">Aucune</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) old('post_category_id', $post->post_category_id) === (string) $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                    <a href="{{ route('admin.post-categories.index') }}" class="mt-1.5 inline-block text-xs font-semibold text-brand-700">Gérer les catégories →</a></label>
                <label class="block"><span class="field-label">Service lié</span>
                    <select name="pole" class="field">
                        <option value="">Aucun (contact général)</option>
                        @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $post->pole) === $key)>{{ $p['name'] }}</option>@endforeach
                    </select>
                    <span class="mt-1.5 block text-xs text-slate-500">Affiche un bouton de devis vers ce service en fin d'article.</span></label>
            </x-admin.section>

            <x-admin.section title="Image de couverture" icon="sparkles">
                <x-admin.image-field name="cover_file" :current="$post->coverUrl()" remove="remove_cover" label="Image" aspect="aspect-[16/10]" help="Paysage, 5 Mo max. Sert aussi au partage WhatsApp / Facebook." />
                <x-admin.text name="cover_alt" label="Description de l'image" :value="$post->cover_alt" :max="200" />
            </x-admin.section>
        </div>

        @can('publications-gerer')
        <x-admin.save-bar :label="$editing ? 'Enregistrer' : 'Créer l\'article'" :back="route('admin.posts.index')" />
        @endcan
    </form>

    @if ($editing)
        @can('publications-supprimer')
        <div class="mt-10 mb-24 flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-red-800">Supprimer l'article</p>
                <p class="text-sm text-red-700/80">Pour le retirer du site sans le perdre, repassez-le en brouillon.</p>
            </div>
            <x-admin.delete-button :action="route('admin.posts.destroy', $post)" label="Supprimer l'article" />
        </div>
        @endcan
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
