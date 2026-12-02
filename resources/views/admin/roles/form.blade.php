@php
    use App\Support\PermissionCatalog;
    $editing = $role->exists;
    $isAdmin = $role->isAdmin();
    $color = old('color', $role->color ?? 'brand');
    $total = $permissions->count();
@endphp
<x-layouts.admin :title="$editing ? 'Rôle '.$role->name : 'Nouveau rôle'">
    <x-slot:header>
        <div class="min-w-0">
            <a href="{{ route('admin.roles.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Rôles & permissions</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? $role->name : 'Nouveau rôle' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $isAdmin ? 'Rôle protégé : accès complet à tout le back-office.' : 'Donnez un nom au rôle, puis cochez ce qu\'il permet de faire.' }}</p>
        </div>
    </x-slot:header>

    <form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="grid gap-6 lg:grid-cols-[21rem_1fr] lg:items-start" data-once data-dirty-form data-role-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- ═══ Colonne : identité du rôle ═══ --}}
        <div class="space-y-6 lg:sticky lg:top-20">
            <section class="card overflow-hidden">
                <div class="h-2 transition-colors {{ PermissionCatalog::color($color)[2] }}" data-color-bar></div>
                <div class="space-y-5 p-5 sm:p-6">
                    <label class="block"><span class="field-label">Nom du rôle *</span>
                        <input name="name" class="field !text-base font-semibold" value="{{ old('name', $role->name) }}" required maxlength="80" placeholder="Ex. : Assistante commerciale">
                        @error('name') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="field-label">Description</span>
                        <textarea name="description" rows="3" class="field" maxlength="300" placeholder="Ce que fait une personne avec ce rôle.">{{ old('description', $role->description) }}</textarea></label>
                    <fieldset>
                        <legend class="field-label">Couleur</legend>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach (PermissionCatalog::COLORS as $key => [$soft, $txt, $solid])
                                <label class="cursor-pointer" title="{{ $key }}">
                                    <input type="radio" name="color" value="{{ $key }}" @checked($color === $key) class="peer sr-only" data-color-choice data-solid="{{ $solid }}">
                                    <span class="flex size-9 items-center justify-center rounded-full {{ $solid }} text-white ring-offset-2 transition peer-checked:ring-2 peer-checked:ring-ink peer-focus-visible:ring-2 [&>svg]:opacity-0 peer-checked:[&>svg]:opacity-100"><x-icon name="check" class="size-4" /></span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </section>

            @unless ($isAdmin)
                <section class="card p-5 sm:p-6">
                    <div class="flex items-end justify-between">
                        <p class="text-sm font-medium text-slate-600">Permissions accordées</p>
                        <p class="font-display text-2xl font-semibold text-ink"><span data-perm-count>{{ count($granted) }}</span><span class="text-base text-slate-400"> / {{ $total }}</span></p>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div data-count-bar class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $total ? round(100 * count($granted) / $total) : 0 }}%"></div></div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" data-check-all class="btn border border-slate-200 bg-white !py-2 text-xs text-slate-700 hover:border-brand-400">Tout cocher</button>
                        <button type="button" data-uncheck-all class="btn border border-slate-200 bg-white !py-2 text-xs text-slate-700 hover:border-red-300 hover:text-red-600">Tout décocher</button>
                    </div>
                    @if ($otherRoles->isNotEmpty())
                        <label class="mt-4 block"><span class="field-label !text-xs">Copier les permissions d'un autre rôle</span>
                            <select class="field !py-2.5 text-sm" data-copy-role>
                                <option value="">Choisir un rôle…</option>
                                @foreach ($otherRoles as $other)<option value="{{ $other->permissions->pluck('slug')->join(',') }}">{{ $other->name }} ({{ $other->permissions->count() }})</option>@endforeach
                            </select></label>
                    @endif
                </section>
            @endunless

            @if ($editing && $members->isNotEmpty())
                <section class="card p-5 sm:p-6">
                    <p class="text-sm font-semibold text-ink">{{ $members->count() }} membre(s) avec ce rôle</p>
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($members->take(8) as $m)
                            <li><a href="{{ route('admin.users.show', $m) }}" class="flex items-center gap-3 rounded-xl p-1 hover:bg-slate-50">
                                <x-admin.avatar :user="$m" size="size-8" text="text-[11px]" />
                                <span class="min-w-0"><span class="block truncate text-sm font-medium text-ink">{{ $m->name }}</span><span class="block truncate text-xs text-slate-500">{{ $m->job_title ?: $m->email }}</span></span>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        {{-- ═══ Grille des permissions ═══ --}}
        <div class="min-w-0 space-y-4">
            @if ($isAdmin)
                <div class="card flex items-start gap-4 p-6">
                    <span class="icon-tile-accent !size-12 shrink-0"><x-icon name="shield" class="size-6" /></span>
                    <div>
                        <p class="font-semibold text-ink">Accès complet, non modifiable</p>
                        <p class="mt-1 text-sm text-slate-600">Le rôle Administrateur a automatiquement toutes les permissions, y compris celles ajoutées à l'avenir. Vous pouvez seulement changer son nom, sa description et sa couleur.</p>
                    </div>
                </div>
            @else
                @error('permissions') <p class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p> @enderror
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                    <input type="search" data-perm-search placeholder="Rechercher une permission…" class="field !rounded-2xl !py-3.5 !pl-12">
                </div>
                @foreach ($catalog as $category => [$icon, $intro, $perms])
                    <section class="card overflow-hidden" data-perm-group>
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                            <span class="icon-tile !size-10 shrink-0 !rounded-xl"><x-icon :name="$icon" class="size-5" /></span>
                            <div class="min-w-0 flex-1">
                                <h2 class="font-semibold text-ink">{{ $category }}</h2>
                                <p class="truncate text-xs text-slate-500">{{ $intro }}</p>
                            </div>
                            <span class="hidden text-xs font-semibold text-slate-500 sm:block" data-group-count></span>
                            <label class="relative inline-flex shrink-0 cursor-pointer items-center gap-2" title="Tout cocher dans cette catégorie">
                                <input type="checkbox" class="peer sr-only" data-group-toggle>
                                <span class="text-xs font-medium text-slate-500 peer-checked:text-brand-700">Tout</span>
                                <span class="relative h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-brand-600 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                            </label>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @foreach ($perms as $slug => $defaults)
                                @php $perm = $permissions[$slug] ?? null; @endphp
                                @continue(! $perm)
                                <li data-perm-item data-search="{{ $perm->name }} {{ $perm->description }} {{ $slug }} {{ $category }}">
                                    <label class="flex cursor-pointer items-center gap-4 px-5 py-3.5 transition hover:bg-slate-50 has-[:checked]:bg-brand-50/40">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-medium text-ink">{{ $perm->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $perm->description }}</span>
                                        </span>
                                        <code class="hidden rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500 md:block">{{ $slug }}</code>
                                        <input type="checkbox" name="permissions[]" value="{{ $slug }}" @checked(in_array($slug, $granted, true)) class="peer sr-only" data-perm>
                                        <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition peer-checked:bg-green-500 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                <p data-perm-empty hidden class="card p-8 text-center text-sm text-slate-500">Aucune permission ne correspond.</p>
            @endif
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer le rôle' : 'Créer le rôle'" :back="route('admin.roles.index')" />
    </form>

    @if ($editing && ! $role->is_system)
        <div class="mt-8 mb-24 flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 sm:flex-row sm:items-center sm:justify-between lg:ml-[22.5rem]">
            <div>
                <p class="font-semibold text-red-800">Supprimer le rôle</p>
                <p class="text-sm text-red-700/80">{{ $members->isEmpty() ? 'Aucun membre ne l\'utilise.' : 'Impossible tant que des membres ont ce rôle : changez d\'abord leur rôle.' }}</p>
            </div>
            @if ($members->isEmpty())
                <x-admin.delete-button :action="route('admin.roles.destroy', $role)" label="Supprimer" confirm="Supprimer ce rôle ?" />
            @endif
        </div>
    @else
        <div class="h-24"></div>
    @endif
</x-layouts.admin>
