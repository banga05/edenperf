<x-layouts.admin title="Rôles">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Rôles & permissions</h1>
            <p class="mt-1 text-sm text-slate-500">Chaque rôle regroupe des permissions. Donnez un rôle à chaque membre de l'équipe.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.permissions.index') }}" class="btn-outline"><x-icon name="layout" class="size-4" /> Catalogue des permissions</a>
            @can('roles-gerer')<a href="{{ route('admin.roles.create') }}" class="btn-accent">+ Nouveau rôle</a>@endcan
        </div>
    </x-slot:header>

    {{-- Onglets Rôles / Permissions --}}
    <nav class="mb-6 inline-flex rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-200">
        <a href="{{ route('admin.roles.index') }}" class="rounded-xl bg-brand-950 px-4 py-2 text-sm font-semibold text-white">Rôles <span class="opacity-60">{{ $roles->count() }}</span></a>
        <a href="{{ route('admin.permissions.index') }}" class="rounded-xl px-4 py-2 text-sm font-medium text-slate-600 hover:text-ink">Permissions <span class="opacity-60">{{ $totalPermissions }}</span></a>
    </nav>

    @error('role') <p class="mb-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p> @enderror

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $role)
            @php
                [$soft, $txt, $solid] = $role->colors();
                $count = $role->isAdmin() ? $totalPermissions : $role->permissions->count();
                $pct = $totalPermissions ? round(100 * $count / $totalPermissions) : 0;
            @endphp
            <article class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-xl">
                <div class="h-1.5 {{ $solid }}"></div>
                <div class="flex flex-1 flex-col p-6">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex size-12 items-center justify-center rounded-2xl {{ $soft }} {{ $txt }}"><x-icon :name="$role->isAdmin() ? 'shield' : 'users'" class="size-6" /></span>
                        @if ($role->is_system)
                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600"><x-icon name="shield" class="size-3" /> Protégé</span>
                        @endif
                    </div>
                    <h2 class="mt-4 font-display text-xl font-semibold text-ink">{{ $role->name }}</h2>
                    <p class="mt-1 line-clamp-2 min-h-10 text-sm text-slate-600">{{ $role->description ?: 'Pas de description.' }}</p>

                    <div class="mt-5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-600">{{ $role->isAdmin() ? 'Accès complet' : $count.' permission(s) sur '.$totalPermissions }}</span>
                            <span class="font-semibold {{ $txt }}">{{ $pct }} %</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $solid }}" style="width: {{ $pct }}%"></div></div>
                    </div>

                    <div class="mt-5 flex items-center justify-between gap-3">
                        <div class="flex items-center">
                            @if ($role->users->isEmpty())
                                <span class="text-sm text-slate-400">Aucun membre</span>
                            @else
                                <div class="flex -space-x-2.5">
                                    @foreach ($role->users->take(5) as $member)
                                        <x-admin.avatar :user="$member" size="size-9" text="text-xs" class="ring-2 ring-white" title="{{ $member->name }}" />
                                    @endforeach
                                </div>
                                <span class="ml-3 text-sm text-slate-600">{{ $role->users_count }} membre(s)</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-6 py-3.5">
                    <a href="{{ route('admin.users.index', ['role' => $role->id]) }}" class="text-sm font-medium text-slate-500 hover:text-brand-700">Voir les membres</a>
                    @can('roles-gerer')
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn-outline !px-4 !py-2 text-sm"><x-icon name="pencil" class="size-4" /> {{ $role->isAdmin() ? 'Voir' : 'Modifier' }}</a>
                    @endcan
                </div>
            </article>
        @endforeach

        @can('roles-gerer')
            <a href="{{ route('admin.roles.create') }}" class="flex min-h-64 flex-col items-center justify-center gap-3 rounded-3xl border-2 border-dashed border-slate-300 p-6 text-center text-slate-500 transition hover:border-brand-400 hover:bg-white hover:text-brand-700">
                <span class="flex size-14 items-center justify-center rounded-full bg-white text-2xl shadow-sm ring-1 ring-slate-200">+</span>
                <span class="font-semibold">Créer un rôle</span>
                <span class="max-w-56 text-xs">Ex. : Assistant(e), Formateur, Stagiaire… puis cochez ses permissions.</span>
            </a>
        @endcan
    </div>

    <div class="mt-8 flex items-start gap-3 rounded-2xl bg-brand-50/60 p-5 text-sm text-slate-700">
        <x-icon name="sparkles" class="mt-0.5 size-5 shrink-0 text-brand-600" />
        <p>Le rôle <strong>Administrateur</strong> a toujours tous les droits et ne peut pas être supprimé. Un rôle attribué à des membres ne peut pas être supprimé : changez d'abord leur rôle. Chaque modification de droits est notée dans le journal d'activité.</p>
    </div>
</x-layouts.admin>
