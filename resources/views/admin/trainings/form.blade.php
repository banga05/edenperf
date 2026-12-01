@php
    $editing = $training->exists;
    $v = fn ($key, $default = null) => old($key, $training->$key ?? $default);
@endphp
<x-layouts.admin :title="$editing ? $training->title : 'Nouvelle formation'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.trainings.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Formations</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? $training->title : 'Nouvelle formation' }}</h1>
        </div>
        @if ($editing)
            <div class="flex gap-2">
                <a href="{{ route('admin.registrations.index', ['formation' => $training->id]) }}" class="btn-outline">Inscriptions</a>
                @if ($training->is_published)<a href="{{ route('trainings.show', $training) }}" target="_blank" class="btn-outline">Voir <x-icon name="external" class="size-4" /></a>@endif
            </div>
        @endif
    </x-slot:header>

    @if ($editing)
        <nav class="sticky top-16 z-20 -mx-4 mb-6 flex gap-2 overflow-x-auto bg-slate-100/90 px-4 py-2 backdrop-blur lg:top-0 lg:mx-0 lg:rounded-2xl lg:px-2">
            <a href="#fiche" class="shrink-0 rounded-full bg-white px-4 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200 hover:text-brand-700">Fiche</a>
            <a href="#sessions" class="shrink-0 rounded-full bg-brand-950 px-4 py-2 text-sm font-medium text-white">Sessions et dates ({{ $training->sessions->count() }})</a>
        </nav>
    @endif

    <form id="fiche" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.trainings.update', $training) : route('admin.trainings.store') }}" class="grid gap-6 lg:grid-cols-[1fr_22rem]" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <section class="card space-y-5 p-5 sm:p-7">
                <label class="block"><span class="field-label">Titre *</span>
                    <input name="title" class="field !text-lg font-semibold" value="{{ $v('title') }}" required maxlength="200" placeholder="Ex. : Excel : tableaux de bord pour PME"></label>
                <x-admin.text name="summary" label="Résumé" help="2 phrases, affiché sur les cartes" :value="$training->summary" :max="400" :rows="2" required />
                <label class="block"><span class="field-label">Objectifs <span class="font-normal text-slate-500">(un par ligne : « À la fin, vous saurez… »)</span></span>
                    <textarea name="objectives_text" rows="5" class="field">{{ old('objectives_text', implode("\n", $training->objectives ?? [])) }}</textarea></label>
                <label class="block"><span class="field-label">Programme détaillé</span>
                    <textarea name="description" rows="14" class="field font-mono !text-sm">{{ $v('description') }}</textarea>
                    <span class="mt-1 block text-xs text-slate-500"><code>## Module 1 : …</code> pour un module, <code>- point</code> pour une liste, <code>**gras**</code>.</span></label>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.text name="audience" label="Pour qui ?" :value="$training->audience" :max="500" :rows="3" />
                    <x-admin.text name="prerequisites" label="Prérequis" :value="$training->prerequisites" :max="500" :rows="3" />
                </div>
            </section>

            <section class="card space-y-5 p-5 sm:p-7">
                <h2 class="text-lg font-semibold">Référencement Google <span class="text-sm font-normal text-slate-500">(facultatif)</span></h2>
                <x-admin.text name="meta_title" label="Titre pour Google" :value="$training->meta_title" />
                <x-admin.text name="meta_description" label="Description pour Google" :value="$training->meta_description" :max="300" :rows="2" />
                <label class="block"><span class="field-label">Adresse</span>
                    <span class="flex items-center rounded-xl border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-4 focus-within:ring-brand-100">
                        <span class="pl-4 text-sm text-slate-400">/formations/</span>
                        <input name="slug" class="w-full rounded-r-xl border-0 bg-transparent py-3 pr-4 pl-0.5 text-base focus:ring-0 focus:outline-none sm:text-sm" value="{{ $v('slug') }}" placeholder="créée à partir du titre">
                    </span></label>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card space-y-4 p-5 sm:p-6">
                <x-admin.toggle name="is_published" :checked="(bool) $v('is_published')" label="Visible sur le site" />
                <x-admin.toggle name="is_featured" :checked="(bool) $v('is_featured')" label="Mise en avant" help="Affichée en premier dans le catalogue." />
                <div class="grid grid-cols-2 gap-3">
                    <label class="block"><span class="field-label">Durée</span><input name="duration" class="field" value="{{ $v('duration') }}" maxlength="60" placeholder="12 heures"></label>
                    <label class="block"><span class="field-label">Niveau</span>
                        <select name="level" class="field">@foreach (\App\Models\Training::LEVELS as $key => $label)<option value="{{ $key }}" @selected($v('level') === $key)>{{ $label }}</option>@endforeach</select></label>
                </div>
                <label class="block"><span class="field-label">Prix (FCFA) <span class="font-normal text-slate-500">(vide = sur devis)</span></span>
                    <input name="price" inputmode="numeric" class="field" value="{{ $v('price') }}" placeholder="Ex. : 75000"></label>
                <x-admin.text name="price_note" label="Précision sur le prix" :value="$training->price_note" :max="120" />
                <div class="grid grid-cols-[1fr_6rem] gap-3">
                    <label class="block"><span class="field-label">Pôle</span>
                        <select name="pole" class="field"><option value="">Aucun</option>@foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected($v('pole') === $key)>{{ $p['short'] }}</option>@endforeach</select></label>
                    <label class="block"><span class="field-label">Ordre</span><input name="position" type="number" class="field" value="{{ $v('position', 0) }}"></label>
                </div>
                <label class="block"><span class="field-label">Icône</span>
                    <select name="icon" class="field">@foreach (\App\Support\Icons::CHOICES as $key => $label)<option value="{{ $key }}" @selected($v('icon') === $key)>{{ $label }}</option>@endforeach</select></label>
            </section>

            <section class="card space-y-3 p-5 sm:p-6">
                <span class="field-label">Image</span>
                <img id="training-cover" src="{{ $training->coverUrl() }}" alt="" @if (! $training->cover) hidden @endif class="aspect-[16/9] w-full rounded-xl border border-slate-200 object-cover">
                <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp" data-preview="training-cover" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                @if ($training->cover)<label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_cover" value="1" class="size-4 accent-red-600"> Retirer l'image</label>@endif
            </section>

            <button type="submit" class="btn-primary w-full !py-4">{{ $editing ? 'Enregistrer la formation' : 'Créer la formation' }}</button>
        </div>
    </form>

    {{-- ═══ Sessions ═══ --}}
    @if ($editing)
        <section id="sessions" class="mt-10 space-y-4">
            <div>
                <h2 class="text-xl font-semibold">Sessions et dates</h2>
                <p class="mt-1 text-sm text-slate-500">Les places restantes se calculent automatiquement (inscriptions non annulées, hors liste d'attente). Une session complète bascule les nouvelles inscriptions en liste d'attente.</p>
            </div>

            @foreach ($training->sessions as $s)
                @php $taken = (int) $s->taken; $past = $s->isPast(); @endphp
                <details class="card group" @if ($errors->any() && old('_session') == $s->id) open @endif>
                    <summary class="flex cursor-pointer list-none flex-col gap-3 p-5 sm:flex-row sm:items-center [&::-webkit-details-marker]:hidden">
                        <span class="flex w-16 shrink-0 flex-col items-center rounded-2xl py-2 {{ $past ? 'bg-slate-200 text-slate-600' : 'bg-brand-950 text-white' }}">
                            <span class="font-display text-2xl leading-none font-semibold">{{ $s->starts_on->format('d') }}</span>
                            <span class="mt-1 text-xs uppercase">{{ $s->starts_on->translatedFormat('M Y') }}</span>
                        </span>
                        <span class="flex-1">
                            <span class="block font-semibold text-ink">{{ ucfirst($s->datesLabel()) }} @if ($past)<span class="text-xs font-normal text-slate-500">(passée)</span>@endif @unless ($s->is_open)<span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Inscriptions fermées</span>@endunless</span>
                            <span class="block text-sm text-slate-500">{{ $s->schedule ? $s->schedule.' · ' : '' }}{{ $s->formatLabel() }}{{ $s->location ? ' · '.$s->location : '' }} · {{ $s->priceLabel() }}</span>
                        </span>
                        <span class="flex items-center gap-3">
                            <span class="w-32">
                                <span class="block text-sm font-semibold text-ink">{{ $taken }} / {{ $s->seats }} places</span>
                                <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full {{ $taken >= $s->seats ? 'bg-accent-500' : 'bg-brand-600' }}" style="width: {{ min(100, $s->seats ? round(100 * $taken / $s->seats) : 0) }}%"></span></span>
                            </span>
                            <span class="text-sm font-semibold text-brand-700 group-open:hidden">Modifier</span>
                        </span>
                    </summary>
                    <div class="border-t border-slate-100 p-5">
                        <div class="mb-5 flex flex-wrap gap-2">
                            <a href="{{ route('admin.registrations.index', ['session' => $s->id]) }}" class="btn-outline !py-2">Voir les inscrits</a>
                            <a href="{{ route('admin.sessions.export', $s) }}" class="btn-outline !py-2">Télécharger la liste (Excel)</a>
                        </div>
                        <form method="POST" action="{{ route('admin.sessions.update', $s) }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_session" value="{{ $s->id }}">
                            @include('admin.trainings._session-fields', ['s' => $s])
                            <button type="submit" class="btn-primary">Enregistrer la session</button>
                        </form>
                        <div class="mt-4 flex justify-end"><x-admin.delete-button :action="route('admin.sessions.destroy', $s)" label="Supprimer la session" confirm="Supprimer cette session ? Ses inscriptions sont conservées, sans date." /></div>
                    </div>
                </details>
            @endforeach

            <form method="POST" action="{{ route('admin.sessions.store', $training) }}" class="card space-y-4 border-2 border-dashed !border-brand-200 p-5 sm:p-6">
                @csrf
                <h3 class="font-semibold">+ Ajouter une session</h3>
                @include('admin.trainings._session-fields', ['s' => new \App\Models\TrainingSession(['format' => 'presentiel', 'seats' => 10, 'is_open' => true, 'location' => $site['address'].', '.$site['city']])])
                <button type="submit" class="btn-accent">Ajouter la session</button>
            </form>
        </section>

        <div class="mt-10 flex justify-end border-t border-slate-200 pt-6">
            <x-admin.delete-button :action="route('admin.trainings.destroy', $training)" label="Supprimer la formation" confirm="Supprimer cette formation et ses sessions ?" />
        </div>
    @endif
</x-layouts.admin>
