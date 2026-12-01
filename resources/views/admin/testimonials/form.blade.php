@php $editing = $testimonial->exists; @endphp
<x-layouts.admin :title="$editing ? $testimonial->name : 'Nouveau témoignage'">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.testimonials.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Témoignages</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier le témoignage' : 'Nouveau témoignage' }}</h1>
        </div>
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" class="grid max-w-4xl gap-6 lg:grid-cols-[1.5fr_1fr]" data-once>
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="card space-y-5 p-5 sm:p-7">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="field-label">Nom du client *</label>
                    <input id="name" name="name" class="field" value="{{ old('name', $testimonial->name) }}" required>
                </div>
                <div>
                    <label for="role" class="field-label">Fonction / type</label>
                    <input id="role" name="role" class="field" value="{{ old('role', $testimonial->role) }}" placeholder="Ex. : Restaurant, Dakar">
                </div>
            </div>
            <div>
                <label for="quote" class="field-label">Témoignage *</label>
                <textarea id="quote" name="quote" rows="7" class="field" required maxlength="2000">{{ old('quote', $testimonial->quote) }}</textarea>
                <p class="mt-1.5 text-xs text-slate-500">Les guillemets « » sont ajoutés automatiquement sur le site.</p>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card space-y-4 p-5 sm:p-6">
                <x-admin.toggle name="is_published" :checked="old('is_published', $testimonial->is_published)" label="Visible sur le site" />
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="rating" class="field-label">Note</label>
                        <select id="rating" name="rating" class="field">
                            <option value="">Aucune</option>
                            @for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected((int) old('rating', $testimonial->rating) === $i)>{{ str_repeat('★', $i) }}</option>@endfor
                        </select>
                    </div>
                    <div>
                        <label for="position" class="field-label">Ordre</label>
                        <input id="position" name="position" type="number" inputmode="numeric" class="field" value="{{ old('position', $testimonial->position ?? 0) }}">
                    </div>
                </div>
                <div>
                    <label for="pole" class="field-label">Afficher sur la page du pôle</label>
                    <select id="pole" name="pole" class="field">
                        <option value="">Accueil uniquement (général)</option>
                        @foreach (\App\Support\Poles::all() as $key => $p)<option value="{{ $key }}" @selected(old('pole', $testimonial->pole) === $key)>{{ $p['name'] }}</option>@endforeach
                    </select>
                </div>
            </section>

            <section class="card space-y-3 p-5 sm:p-6">
                <label for="logo_file" class="field-label">Logo ou photo du client</label>
                <img id="logo-preview" src="{{ \App\Support\Media::url($testimonial->logo) }}" alt="" @if (! $testimonial->logo) hidden @endif class="size-20 rounded-2xl border border-slate-200 bg-white object-contain p-2">
                <input id="logo_file" name="logo_file" type="file" accept="image/jpeg,image/png,image/webp" data-preview="logo-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
                @if ($testimonial->logo)
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_logo" value="1" class="size-4 accent-red-600"> Retirer l'image actuelle</label>
                @endif
                <p class="text-xs text-slate-500">Carrée de préférence, 2 Mo maximum. Sans image, les initiales sont affichées.</p>
            </section>

            <button type="submit" class="btn-primary w-full !py-3.5">{{ $editing ? 'Enregistrer' : 'Ajouter le témoignage' }}</button>
        </div>
    </form>

    @if ($editing)
        <div class="mt-8 flex max-w-4xl justify-end border-t border-slate-200 pt-6">
            <x-admin.delete-button :action="route('admin.testimonials.destroy', $testimonial)" label="Supprimer le témoignage" />
        </div>
    @endif
</x-layouts.admin>
