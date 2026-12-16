@php
    use App\Support\MediaLibrary;

    $unused = $files->filter(fn ($f) => ! $f['uses'])->count();
    $filters = [
        '' => ['Toutes', $files->count()],
        'utilisee' => ['Utilisées', $files->count() - $unused],
        'inutilisee' => ['Non utilisées', $unused],
    ];
    foreach ($files->groupBy('folder') as $folder => $group) {
        $filters['dossier-'.($folder ?: 'autres')] = [$group->first()['folder_label'], $group->count()];
    }
@endphp
<x-layouts.admin title="Médiathèque">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Médiathèque</h1>
            <p class="mt-1 text-sm text-slate-500">Toutes les images du site, avec la page où chacune apparaît. Les images envoyées ici s'insèrent ensuite dans les articles avec le bouton « Image ».</p>
        </div>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$files->count(), $files->count() > 1 ? 'images' : 'image', 'photo', 'brand'],
        [MediaLibrary::humanSize($totalSize), 'espace utilisé', 'database', 'slate'],
        [$files->count() - $unused, 'utilisées sur le site', 'check', 'green'],
        [$unused, $unused > 1 ? 'non utilisées' : 'non utilisée', 'sparkles', 'accent'],
    ]" />

    {{-- Envoi : clic ou glisser-déposer, plusieurs images à la fois, envoi dès le choix --}}
    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="mb-6" data-once>
        @csrf
        <label data-dropzone class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 bg-white px-4 py-8 text-center transition hover:border-brand-400 hover:bg-brand-50/40 data-[drag]:border-brand-600 data-[drag]:bg-brand-50">
            <span class="flex size-12 items-center justify-center rounded-full bg-brand-50 text-brand-600"><x-icon name="photo" class="size-6" /></span>
            <span class="font-medium text-ink">Ajouter des images</span>
            <span class="text-sm text-slate-500">Cliquez ou glissez-les ici · JPG, PNG ou WebP, 5 Mo max., jusqu'à 20 à la fois</span>
            <span class="text-xs text-slate-400">Elles sont réduites et compressées automatiquement.</span>
            <input type="file" name="files[]" multiple accept="image/jpeg,image/png,image/webp" data-autosubmit class="sr-only">
        </label>
        <p data-upload-progress hidden class="mt-2 text-center text-sm font-medium text-brand-700">Envoi en cours…</p>
    </form>

    <div>
        <x-admin.toolbar placeholder="Rechercher une image ou une page…" :filters="$filters" />

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
            @forelse ($files as $file)
                <article data-search="{{ $file['name'] }} {{ $file['folder_label'] }} {{ implode(' ', array_column($file['uses'], 'label')) }}"
                         data-filter="{{ $file['uses'] ? 'utilisee' : 'inutilisee' }} dossier-{{ $file['folder'] ?: 'autres' }}"
                         class="card flex flex-col overflow-hidden">
                    <a href="{{ $file['src'] }}" target="_blank" class="relative block aspect-[4/3] overflow-hidden bg-[repeating-conic-gradient(#f1f5f9_0_25%,#fff_0_50%)] bg-[length:16px_16px]" title="Ouvrir en grand">
                        <img src="{{ $file['src'] }}" alt="" loading="lazy" class="size-full {{ $file['folder'] === 'clients' ? 'object-contain p-4' : 'object-cover' }}">
                        <span class="absolute top-2 left-2 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold text-slate-700 shadow-sm">{{ $file['folder_label'] }}</span>
                    </a>
                    <div class="flex flex-1 flex-col gap-2 p-3">
                        <p class="truncate text-sm font-medium text-ink" title="{{ $file['name'] }}">{{ $file['name'] }}</p>
                        <p class="text-xs text-slate-500">
                            @if ($file['width']){{ $file['width'] }} × {{ $file['height'] }} px · @endif{{ MediaLibrary::humanSize($file['size']) }}
                        </p>
                        @if ($file['uses'])
                            <ul class="space-y-1 text-xs">
                                @foreach ($file['uses'] as $use)
                                    <li><a href="{{ $use['url'] }}" class="flex items-start gap-1 text-green-700 hover:underline"><x-icon name="check" class="mt-px size-3.5 shrink-0" /> <span class="line-clamp-2">{{ $use['label'] }}</span></a></li>
                                @endforeach
                            </ul>
                        @else
                            <p><span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Non utilisée</span></p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 border-t border-slate-100 p-2">
                        <button type="button" data-copy="{{ $file['url'] }}" class="btn-outline flex-1 !px-2 !py-1.5 text-xs" title="Copier l'adresse de l'image">
                            <x-icon name="clipboard" class="size-4" /> Copier le lien
                        </button>
                        @unless ($file['uses'])
                            <form method="POST" action="{{ route('admin.media.destroy') }}" data-confirm-inline class="flex-1">
                                @csrf @method('DELETE')
                                <input type="hidden" name="path" value="{{ $file['path'] }}">
                                <button type="submit" data-confirm-label="Confirmer ?" class="btn w-full border border-red-200 bg-white !px-2 !py-1.5 text-xs text-red-600 hover:bg-red-50">Supprimer</button>
                            </form>
                        @endunless
                    </div>
                </article>
            @empty
                <x-admin.empty icon="photo" title="Aucune image pour l'instant" text="Ajoutez des images ci-dessus : vous pourrez ensuite les insérer dans vos articles." class="col-span-full" />
            @endforelse
        </div>
        <p data-list-empty hidden class="card mt-5 p-10 text-center text-sm text-slate-500">Aucune image ne correspond.</p>
    </div>
</x-layouts.admin>
