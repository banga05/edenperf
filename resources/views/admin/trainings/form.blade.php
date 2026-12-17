@php
    $editing = $training->exists;
    $v = fn ($key, $default = null) => old($key, $training->$key ?? $default);
    $nav = ['presentation' => ['Présentation', 'academic'], 'programme' => ['Programme', 'book'], 'pratique' => ['Infos pratiques', 'banknotes'], 'google' => ['Google', 'search']]
        + ($editing ? ['sessions' => ['Sessions ('.$training->sessions->count().')', 'calendar']] : []);
@endphp
<x-layouts.admin :title="$editing ? $training->title : 'Nouvelle formation'">
    <x-slot:header>
        <div class="min-w-0">
            <a href="{{ route('admin.trainings.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Formations</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? $training->title : 'Nouvelle formation' }}</h1>
            @if ($editing)
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                    <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-green-50 text-green-700' => $training->is_published, 'bg-slate-100 text-slate-600' => ! $training->is_published])>{{ $training->is_published ? 'En ligne' : 'Masquée' }}</span>
                    Modifiée {{ $training->updated_at->diffForHumans() }}
                </p>
            @endif
        </div>
        @if ($editing)
            <div class="flex flex-wrap gap-2">
                @can('inscriptions-voir')<a href="{{ route('admin.registrations.index', ['formation' => $training->id]) }}" class="btn-outline"><x-icon name="users" class="size-4" /> Inscriptions</a>@endcan
                @if ($training->is_published)<a href="{{ route('trainings.show', $training) }}" target="_blank" class="btn-outline"><x-icon name="external" class="size-4" /> Voir</a>@endif
            </div>
        @endif
    </x-slot:header>

    <x-admin.form-nav :sections="$nav" />

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.trainings.update', $training) : route('admin.trainings.store') }}" class="grid gap-6 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-admin.section id="presentation" title="Présentation" icon="academic" intro="Ce que voit le visiteur sur la carte de la formation et en haut de sa page.">
                <label class="block"><span class="field-label">Titre de la formation *</span>
                    <input name="title" class="field !text-lg font-semibold" value="{{ $v('title') }}" required maxlength="200" placeholder="Ex. : Excel : tableaux de bord pour PME">
                    @error('title') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="field-label">Résumé *</span>
                    <textarea name="summary" rows="3" class="field" required maxlength="400" data-count="220" placeholder="En 2 phrases : à qui elle s'adresse et ce qu'on y apprend.">{{ $v('summary') }}</textarea>
                    @error('summary') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <label class="block"><span class="field-label">Objectifs</span>
                    <textarea name="objectives_text" rows="5" class="field" placeholder="Construire un tableau croisé dynamique&#10;Créer un tableau de bord mensuel&#10;…">{{ old('objectives_text', implode("\n", $training->objectives ?? [])) }}</textarea>
                    <span class="mt-1.5 block text-xs text-slate-500">Un objectif par ligne : ils s'affichent avec une coche « À la fin, vous saurez… ».</span></label>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.text name="audience" label="Pour qui ?" :value="$training->audience" :max="500" :rows="3" />
                    <x-admin.text name="prerequisites" label="Prérequis" :value="$training->prerequisites" :max="500" :rows="3" />
                </div>
            </x-admin.section>

            <x-admin.section id="programme" title="Programme détaillé" icon="book" intro="Le contenu module par module, affiché sur la page de la formation.">
                <textarea name="description" rows="14" class="field font-mono !text-sm !leading-relaxed" placeholder="## Module 1 : Les bases&#10;- Saisir et mettre en forme&#10;- Formules essentielles">{{ $v('description') }}</textarea>
                <div class="flex flex-wrap gap-x-5 gap-y-1 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600">
                    <span><code class="font-semibold">## Module 1</code> titre de module</span>
                    <span><code class="font-semibold">- point</code> liste</span>
                    <span><code class="font-semibold">**gras**</code> gras</span>
                    <span>ligne vide = nouveau paragraphe</span>
                </div>
            </x-admin.section>

            <x-admin.seo :model="$training" :prefix="parse_url(url('/'), PHP_URL_HOST).'/formations/'" title-source="title" desc-source="summary">
                <x-admin.slug-field :prefix="'/formations/'" :value="$training->slug" label="Adresse de la page" />
            </x-admin.seo>
        </div>

        {{-- ═══ Colonne latérale ═══ --}}
        <div class="min-w-0 space-y-6">
            <x-admin.section title="Publication" icon="eye">
                <x-admin.toggle name="is_published" :checked="(bool) $v('is_published')" label="Visible sur le site" help="Masquée : absente du catalogue, inscriptions impossibles." />
                <x-admin.toggle name="is_featured" :checked="(bool) $v('is_featured')" label="Mise en avant" help="Affichée en premier dans le catalogue." />
            </x-admin.section>

            <x-admin.section id="pratique" title="Infos pratiques" icon="banknotes" accent>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block"><span class="field-label">Durée</span><input name="duration" class="field" value="{{ $v('duration') }}" maxlength="60" placeholder="12 heures"></label>
                    <label class="block"><span class="field-label">Niveau</span>
                        <select name="level" class="field">@foreach (\App\Models\Training::LEVELS as $key => $label)<option value="{{ $key }}" @selected($v('level') === $key)>{{ $label }}</option>@endforeach</select></label>
                </div>
                <label class="block"><span class="field-label">Prix</span>
                    <span class="flex items-center overflow-hidden rounded-xl border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-4 focus-within:ring-brand-100">
                        <input name="price" inputmode="numeric" class="w-full min-w-0 border-0 bg-transparent px-4 py-3 text-base focus:ring-0 focus:outline-none sm:text-sm" value="{{ $v('price') }}" placeholder="Vide = sur devis">
                        <span class="border-l border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">FCFA</span>
                    </span>
                    @error('price') <span class="field-error block">{{ $message }}</span> @enderror</label>
                <x-admin.text name="price_note" label="Précision sur le prix" :value="$training->price_note" :max="120" />
                <div class="grid grid-cols-[1fr_5.5rem] gap-3">
                    <label class="block"><span class="field-label">Pôle</span>
                        <select name="pole" class="field"><option value="">Aucun</option>@foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected($v('pole') === $key)>{{ $p['short'] }}</option>@endforeach</select></label>
                    <label class="block"><span class="field-label">Ordre</span><input name="position" type="number" inputmode="numeric" class="field text-center" value="{{ $v('position', 0) }}"></label>
                </div>
                <label class="block"><span class="field-label">Icône (si pas d'image)</span>
                    <select name="icon" class="field">@foreach (\App\Support\Icons::CHOICES as $key => $label)<option value="{{ $key }}" @selected($v('icon') === $key)>{{ $label }}</option>@endforeach</select></label>
            </x-admin.section>

            <x-admin.section title="Image" icon="sparkles">
                <x-admin.image-field name="cover_file" :current="$training->coverUrl()" remove="remove_cover" label="Image de la formation" help="Paysage, 5 Mo maximum." />
            </x-admin.section>
        </div>

        @can('formations-gerer')
        <x-admin.save-bar :label="$editing ? 'Enregistrer la formation' : 'Créer la formation'" :back="route('admin.trainings.index')" />
        @endcan
    </form>

    {{-- ═══ Sessions ═══ --}}
    @if ($editing)
        <section id="sessions" data-section class="mt-10 scroll-mt-36 space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold">Sessions et dates</h2>
                    <p class="mt-1 max-w-2xl text-sm text-slate-500">Les places restantes se calculent toutes seules. Une session complète met les nouvelles inscriptions en liste d'attente.</p>
                </div>
                @can('formations-gerer')<a href="#nouvelle-session" class="btn-accent">+ Ajouter une session</a>@endcan
            </div>

            @forelse ($training->sessions as $s)
                @php $taken = (int) $s->taken; $past = $s->isPast(); $full = $taken >= $s->seats; @endphp
                <details class="card group overflow-hidden" @if ($errors->any() && old('_session') == $s->id) open @endif>
                    <summary class="flex cursor-pointer list-none items-center gap-4 p-4 sm:p-5 [&::-webkit-details-marker]:hidden">
                        <span class="flex w-14 shrink-0 flex-col items-center rounded-2xl py-2 {{ $past ? 'bg-slate-200 text-slate-600' : 'bg-brand-950 text-white' }}">
                            <span class="font-display text-xl leading-none font-semibold">{{ $s->starts_on->format('d') }}</span>
                            <span class="mt-1 text-[10px] uppercase">{{ $s->starts_on->translatedFormat('M y') }}</span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-1.5 font-semibold text-ink">
                                {{ ucfirst($s->datesLabel()) }}
                                @if ($past)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Passée</span>@endif
                                @unless ($s->is_open)<span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">Inscriptions fermées</span>@endunless
                                @if ($full && ! $past)<span class="rounded-full bg-accent-50 px-2 py-0.5 text-[11px] font-semibold text-accent-600">Complète</span>@endif
                            </span>
                            <span class="block truncate text-sm text-slate-500">{{ $s->schedule ? $s->schedule.' · ' : '' }}{{ $s->formatLabel() }} · {{ $s->priceLabel() }}</span>
                            <span class="mt-2 flex items-center gap-2 sm:hidden">
                                <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full {{ $full ? 'bg-accent-500' : 'bg-brand-600' }}" style="width: {{ min(100, $s->seats ? round(100 * $taken / $s->seats) : 0) }}%"></span></span>
                                <span class="text-xs font-semibold text-ink">{{ $taken }}/{{ $s->seats }}</span>
                            </span>
                        </span>
                        <span class="hidden w-36 sm:block">
                            <span class="block text-sm font-semibold text-ink">{{ $taken }} / {{ $s->seats }} places</span>
                            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full {{ $full ? 'bg-accent-500' : 'bg-brand-600' }}" style="width: {{ min(100, $s->seats ? round(100 * $taken / $s->seats) : 0) }}%"></span></span>
                        </span>
                        <x-icon name="chevron-down" class="size-5 shrink-0 text-slate-400 transition group-open:rotate-180" />
                    </summary>
                    <div class="border-t border-slate-100 bg-slate-50/50 p-4 sm:p-5">
                        @can('inscriptions-exporter')
                        <div class="mb-5 grid grid-cols-2 gap-2 sm:flex">
                            <a href="{{ route('admin.registrations.index', ['session' => $s->id]) }}" class="btn-outline !py-2.5 text-sm"><x-icon name="users" class="size-4" /> Inscrits</a>
                            <a href="{{ route('admin.sessions.export', $s) }}" class="btn-outline !py-2.5 text-sm"><x-icon name="database" class="size-4" /> Liste Excel</a>
                            @if ($s->isPast())
                                @can('inscriptions-traiter')
                                    <form method="POST" action="{{ route('admin.certificates.session', $s) }}" class="col-span-2 sm:col-span-1">@csrf
                                        <button class="btn-primary w-full !py-2.5 text-sm"><x-icon name="academic" class="size-4" /> Envoyer les attestations</button></form>
                                @endcan
                            @endif
                        </div>
                        @endcan
                        <form method="POST" action="{{ route('admin.sessions.update', $s) }}" class="space-y-4" data-once>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_session" value="{{ $s->id }}">
                            @include('admin.trainings._session-fields', ['s' => $s])
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                                <button type="submit" class="btn-primary">Enregistrer la session</button>
                                <x-admin.delete-button :action="route('admin.sessions.destroy', $s)" label="Supprimer" confirm="Supprimer cette session ? Ses inscriptions sont conservées, sans date." />
                            </div>
                        </form>
                    </div>
                </details>
            @empty
                <x-admin.empty icon="calendar" title="Aucune session programmée" text="Sans date, les visiteurs peuvent quand même se pré-inscrire : vous les recontactez quand une session est fixée." />
            @endforelse

            @can('formations-gerer')
            <form id="nouvelle-session" method="POST" action="{{ route('admin.sessions.store', $training) }}" class="card scroll-mt-36 space-y-4 border-2 border-dashed !border-accent-200 p-5 sm:p-6" data-once>
                @csrf
                <div class="flex items-center gap-3">
                    <span class="icon-tile-accent !size-10 !rounded-xl"><x-icon name="calendar" class="size-5" /></span>
                    <div>
                        <h3 class="font-semibold text-ink">Nouvelle session</h3>
                        <p class="text-sm text-slate-500">Dates, places et lieu. Le prix reprend celui de la formation si vous le laissez vide.</p>
                    </div>
                </div>
                @include('admin.trainings._session-fields', ['s' => new \App\Models\TrainingSession(['format' => 'presentiel', 'seats' => 10, 'is_open' => true, 'location' => $site['address'].', '.$site['city']])])
                <button type="submit" class="btn-accent w-full sm:w-auto">Ajouter la session</button>
            </form>
            @endcan
        </section>

        @can('formations-supprimer')
        <div class="mt-10 mb-24 flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-red-800">Supprimer la formation</p>
                <p class="text-sm text-red-700/80">Impossible si elle a des inscriptions : masquez-la plutôt.</p>
            </div>
            <x-admin.delete-button :action="route('admin.trainings.destroy', $training)" label="Supprimer la formation" confirm="Supprimer cette formation et ses sessions ?" />
        </div>
        @endcan
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
