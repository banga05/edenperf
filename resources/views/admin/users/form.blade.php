@php
    use App\Support\PermissionCatalog;
    $editing = $user->exists;
    $isSelf = $editing && $user->is(auth()->user());
    $roleId = (int) old('role_id', $user->role_id);
    $flat = PermissionCatalog::flat();
    // Aperçu des droits de chaque rôle (affiché quand on choisit un rôle)
    $rolePreview = $roles->mapWithKeys(fn ($r) => [$r->id => $r->isAdmin()
        ? ['all' => true, 'cats' => []]
        : ['all' => false, 'cats' => collect($r->permissions->pluck('slug'))->groupBy(fn ($s) => $flat[$s][2] ?? 'Autre')->map(fn ($g) => $g->map(fn ($s) => $flat[$s][0] ?? $s)->values())->all()]]);
@endphp
<x-layouts.admin :title="$editing ? 'Modifier '.$user->name : 'Inviter un membre'">
    <x-slot:header>
        <div class="min-w-0">
            <a href="{{ $editing ? route('admin.users.show', $user) : route('admin.users.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← {{ $editing ? $user->name : 'Utilisateurs' }}</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $editing ? 'Modifier le compte' : 'Inviter un membre de l\'équipe' }}</h1>
            @unless ($editing)<p class="mt-1 text-sm text-slate-500">Il recevra un e-mail pour choisir lui-même son mot de passe (lien valable 48 h).</p>@endunless
        </div>
    </x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid gap-6 lg:grid-cols-[22rem_1fr] lg:items-start" data-once data-dirty-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- ═══ Identité ═══ --}}
        <section class="card overflow-hidden lg:sticky lg:top-20">
            <div class="relative h-24 bg-gradient-to-br from-brand-900 to-brand-700"><div class="bg-grid absolute inset-0 opacity-40"></div></div>
            <div class="-mt-14 flex flex-col items-center px-6 pb-6">
                <label class="group relative cursor-pointer" title="Changer la photo">
                    @if ($user->photo)
                        <img id="avatar-preview" src="{{ $user->photoUrl() }}" alt="" class="size-28 rounded-full object-cover shadow-xl ring-4 ring-white">
                    @else
                        <img id="avatar-preview" alt="" hidden class="size-28 rounded-full object-cover shadow-xl ring-4 ring-white">
                        <span data-avatar-placeholder class="flex size-28 items-center justify-center rounded-full bg-slate-100 text-slate-400 shadow-xl ring-4 ring-white"><x-icon name="users" class="size-10" /></span>
                    @endif
                    <span class="absolute right-0 bottom-0 flex size-9 items-center justify-center rounded-full bg-accent-500 text-white shadow-lg ring-4 ring-white transition group-hover:scale-110"><x-icon name="pencil" class="size-4" /></span>
                    <input type="file" name="photo_file" accept="image/jpeg,image/png,image/webp" data-preview="avatar-preview" data-avatar-input class="sr-only">
                </label>
                <p class="mt-2 text-xs text-slate-500">Photo facultative · carrée, 3 Mo max.</p>
                @if ($user->photo)<label class="mt-1 flex items-center gap-1.5 text-xs text-red-600"><input type="checkbox" name="remove_photo" value="1" class="size-3.5 accent-red-600"> Retirer la photo</label>@endif
                @error('photo_file') <p class="field-error">{{ $message }}</p> @enderror

                <div class="mt-6 w-full space-y-4">
                    <label class="block"><span class="field-label">Nom complet *</span>
                        <input name="name" class="field" value="{{ old('name', $user->name) }}" required maxlength="120" placeholder="Ex. : Aminata Ba" autocomplete="off">
                        @error('name') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="field-label">E-mail de connexion *</span>
                        <input name="email" type="email" class="field" value="{{ old('email', $user->email) }}" required maxlength="190" placeholder="prenom@exemple.com" autocomplete="off">
                        @error('email') <span class="field-error block">{{ $message }}</span> @enderror</label>
                    <label class="block"><span class="field-label">Fonction</span>
                        <input name="job_title" class="field" value="{{ old('job_title', $user->job_title) }}" maxlength="120" placeholder="Ex. : Chargée de clientèle"></label>
                    <label class="block"><span class="field-label">Téléphone / WhatsApp</span>
                        <input name="phone" type="tel" class="field" value="{{ old('phone', $user->phone) }}" maxlength="40" placeholder="77 000 00 00"></label>
                </div>
            </div>
        </section>

        {{-- ═══ Rôle ═══ --}}
        <div class="min-w-0 space-y-6">
            <x-admin.section title="Rôle" icon="shield" accent intro="Le rôle définit ce que la personne peut voir et faire.">
                <x-slot:aside>
                    @can('roles-gerer')<a href="{{ route('admin.roles.create') }}" class="hidden shrink-0 text-sm font-semibold text-brand-700 hover:underline sm:block">+ Créer un rôle</a>@endcan
                </x-slot:aside>
                @error('role_id') <p class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p> @enderror
                @if ($isSelf)<p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">Vous ne pouvez pas changer votre propre rôle.</p>@endif
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($roles as $r)
                        @php [$soft, $txt, $solid] = $r->colors(); @endphp
                        <label @class(['group relative flex cursor-pointer flex-col rounded-2xl border border-slate-200 bg-white p-4 transition has-[:checked]:border-transparent has-[:checked]:ring-2 has-[:checked]:ring-brand-600 hover:border-slate-300', 'pointer-events-none opacity-50' => $isSelf && $r->id !== $roleId])>
                            <input type="radio" name="role_id" value="{{ $r->id }}" @checked($roleId === $r->id) class="peer sr-only" data-role-choice required>
                            <span class="absolute top-4 right-4 flex size-5 items-center justify-center rounded-full border-2 border-slate-300 text-white peer-checked:border-brand-600 peer-checked:bg-brand-600"><x-icon name="check" class="size-3" /></span>
                            <span class="flex items-center gap-3 pr-7">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $soft }} {{ $txt }}"><x-icon :name="$r->isAdmin() ? 'shield' : 'users'" class="size-5" /></span>
                                <span class="min-w-0">
                                    <span class="block font-semibold text-ink">{{ $r->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $r->isAdmin() ? 'Accès complet' : $r->permissions->count().' permission(s)' }} · {{ $r->users_count }} membre(s)</span>
                                </span>
                            </span>
                            @if ($r->description)<span class="mt-2.5 text-sm leading-snug text-slate-600">{{ $r->description }}</span>@endif
                        </label>
                    @endforeach
                </div>
            </x-admin.section>

            {{-- Aperçu des droits du rôle choisi --}}
            <section class="card p-5 sm:p-7" data-role-preview>
                <h2 class="flex items-center gap-2 text-lg font-semibold"><x-icon name="eye" class="size-5 text-brand-600" /> Ce rôle donne accès à</h2>
                <div data-preview-body class="mt-4 grid gap-3 sm:grid-cols-2"></div>
                <script type="application/json" data-role-data>@json($rolePreview)</script>
            </section>
        </div>

        <x-admin.save-bar :label="$editing ? 'Enregistrer' : 'Créer et envoyer l\'invitation'" :back="$editing ? route('admin.users.show', $user) : route('admin.users.index')" />
    </form>
    <div class="h-24"></div>
</x-layouts.admin>
