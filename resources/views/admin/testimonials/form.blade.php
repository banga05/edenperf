@php
    $editing = $testimonial->exists;
    $rating = (int) old('rating', $testimonial->rating);
@endphp
<x-layouts.admin :title="$editing ? $testimonial->name : 'Nouveau témoignage'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.testimonials.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Témoignages</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier le témoignage' : 'Nouveau témoignage' }}</h1>
        </div>
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="grid gap-6 lg:grid-cols-[1fr_21rem]" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            @if ($testimonial->fromClient())
                <div @class(['flex gap-3 rounded-2xl border p-4 text-sm', 'border-amber-200 bg-amber-50 text-amber-900' => ! $testimonial->is_published, 'border-violet-200 bg-violet-50 text-violet-900' => $testimonial->is_published])>
                    <x-icon name="star" class="mt-0.5 size-5 shrink-0" />
                    <p>
                        <strong>Avis laissé par le client</strong> le {{ $testimonial->created_at->timezone('Africa/Dakar')->translatedFormat('j F Y') }}{{ $testimonial->training ? ', après la formation « '.$testimonial->training->title.' »' : '' }}.
                        @if ($testimonial->registration_id && auth()->user()->can('inscriptions-voir'))<a href="{{ route('admin.registrations.show', $testimonial->registration_id) }}" class="font-semibold underline">Voir l'inscription</a>.@endif
                        @if ($testimonial->quote_request_id && auth()->user()->can('devis-voir'))<a href="{{ route('admin.quotes.show', $testimonial->quote_request_id) }}" class="font-semibold underline">Voir la demande</a>.@endif
                        {{ $testimonial->is_published ? '' : 'Relisez-le (vous pouvez corriger une faute de frappe), puis cochez « Visible sur le site » et enregistrez.' }}
                    </p>
                </div>
            @endif
            <x-admin.section title="Le client" icon="users">
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block"><span class="field-label">Nom du client *</span>
                        <input name="name" class="field" value="{{ old('name', $testimonial->name) }}" required maxlength="120" placeholder="Ex. : Sarah Diop">
                        @error('name') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="field-label">Fonction / activité</span>
                        <input name="role" class="field" value="{{ old('role', $testimonial->role) }}" maxlength="120" placeholder="Ex. : Gérante, restaurant à Dakar"></label>
                </div>
                <label class="block"><span class="field-label">Témoignage *</span>
                    <textarea name="quote" rows="6" class="field !text-base !leading-relaxed" required maxlength="2000" data-count="300" placeholder="Ses mots, sans guillemets.">{{ old('quote', $testimonial->quote) }}</textarea>
                    <span class="block text-xs text-slate-500">Les guillemets « » sont ajoutés automatiquement. 2 à 4 phrases, c'est l'idéal.</span>
                    @error('quote') <span class="field-error block">{{ $message }}</span> @enderror</label>
            </x-admin.section>

            {{-- Aperçu en direct --}}
            <div class="rounded-3xl bg-slate-200/60 p-5 sm:p-8">
                <p class="mb-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Aperçu sur le site</p>
                <figure class="mx-auto max-w-md rounded-3xl bg-white p-6 shadow-xl shadow-brand-950/5" data-testimonial-preview>
                    <div class="flex gap-0.5 text-accent-500" data-preview-stars>
                        @for ($i = 1; $i <= 5; $i++)<x-icon name="star" solid class="size-4 {{ $i <= $rating ? '' : 'text-slate-200' }}" />@endfor
                    </div>
                    <blockquote class="mt-4 leading-relaxed text-slate-700">« <span data-live-text="quote" data-default="Le témoignage du client s'affichera ici.">{{ old('quote', $testimonial->quote) ?: 'Le témoignage du client s\'affichera ici.' }}</span> »</blockquote>
                    <figcaption class="mt-5 flex items-center gap-3">
                        <span class="flex size-11 items-center justify-center overflow-hidden rounded-xl bg-brand-700 font-display font-semibold text-white" data-preview-avatar>
                            @if ($testimonial->logo)<img src="{{ \App\Support\Media::url($testimonial->logo) }}" alt="" class="size-full bg-white object-contain p-1">@else{{ $testimonial->initials() ?: '?' }}@endif
                        </span>
                        <span>
                            <span class="block font-semibold text-ink" data-live-text="name" data-default="Nom du client">{{ old('name', $testimonial->name) ?: 'Nom du client' }}</span>
                            <span class="block text-sm text-slate-500" data-live-text="role" data-default="">{{ old('role', $testimonial->role) }}</span>
                        </span>
                    </figcaption>
                </figure>
            </div>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section title="Affichage" icon="eye">
                <x-admin.toggle name="is_published" :checked="(bool) old('is_published', $testimonial->is_published)" label="Visible sur le site" />
                <fieldset>
                    <legend class="field-label">Note</legend>
                    <div class="flex flex-wrap items-center gap-1" data-star-input>
                        <label class="mr-1 cursor-pointer rounded-lg px-2 py-1 text-xs text-slate-500 ring-1 ring-slate-200 has-[:checked]:bg-slate-100 has-[:checked]:text-ink">
                            <input type="radio" name="rating" value="" class="sr-only" @checked(! $rating)> Aucune
                        </label>
                        @for ($i = 1; $i <= 5; $i++)
                            <label class="cursor-pointer p-0.5" title="{{ $i }} sur 5">
                                <input type="radio" name="rating" value="{{ $i }}" class="sr-only" @checked($rating === $i)>
                                <x-icon name="star" solid class="size-8 transition {{ $i <= $rating ? 'text-accent-500' : 'text-slate-200' }}" data-star="{{ $i }}" />
                                <span class="sr-only">{{ $i }} étoile(s)</span>
                            </label>
                        @endfor
                    </div>
                </fieldset>
                <label class="block"><span class="field-label">Où l'afficher ?</span>
                    <select name="pole" class="field">
                        <option value="">Page d'accueil (général)</option>
                        @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $testimonial->pole) === $key)>Page {{ $p['name'] }}</option>@endforeach
                    </select></label>
                <label class="block"><span class="field-label">Ordre</span>
                    <input name="position" type="number" inputmode="numeric" class="field" value="{{ old('position', $testimonial->position ?? 0) }}">
                    <span class="mt-1.5 block text-xs text-slate-500">Le plus petit nombre s'affiche en premier.</span></label>
            </x-admin.section>

            <x-admin.section title="Logo ou photo" icon="sparkles" accent>
                <x-admin.image-field name="logo_file" :current="\App\Support\Media::url($testimonial->logo)" remove="remove_logo" label="Image" aspect="aspect-square max-w-48 mx-auto" fit="object-contain" help="Carrée, 2 Mo max. Sans image : initiales." />
            </x-admin.section>
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer' : 'Ajouter le témoignage'" :back="route('admin.testimonials.index')" />
    </form>

    @if ($editing)
        <div class="mt-10 mb-24 flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold text-red-800">Supprimer le témoignage</p>
                <p class="text-sm text-red-700/80">Pour le retirer du site sans le perdre, désactivez « Visible sur le site ».</p>
            </div>
            <x-admin.delete-button :action="route('admin.testimonials.destroy', $testimonial)" label="Supprimer" />
        </div>
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
