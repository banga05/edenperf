@php
    $me = auth()->user();
    $tabs = ['' => ['Tous', $stats['total']], 'actifs' => ['Actifs', $stats['active']], 'invitations' => ['Invitations', $stats['pending']], 'desactives' => ['Désactivés', $stats['disabled']]];
    $keep = fn (array $extra) => array_filter(array_merge(['q' => $filters['q'], 'role' => $filters['role'], 'statut' => $filters['statut']], $extra), fn ($v) => $v !== null && $v !== '');
@endphp
<x-layouts.admin title="Utilisateurs">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Utilisateurs</h1>
            <p class="mt-1 text-sm text-slate-500">Votre équipe : qui peut se connecter au back-office, avec quel rôle.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.users.export') }}" class="btn-outline"><x-icon name="database" class="size-4" /> Exporter</a>
            @can('roles-voir')<a href="{{ route('admin.roles.index') }}" class="btn-outline"><x-icon name="shield" class="size-4" /> Rôles</a>@endcan
            @can('utilisateurs-gerer')<a href="{{ route('admin.users.create') }}" class="btn-accent">+ Inviter un membre</a>@endcan
        </div>
    </x-slot:header>

    <x-admin.kpis :items="[
        [$stats['active'], 'compte(s) actif(s)', 'users', 'green'],
        [$stats['pending'], 'invitation(s) en attente', 'mail', $stats['pending'] ? 'accent' : 'slate'],
        [$stats['online'], 'connecté(s) ces 24 h', 'device', 'brand'],
        [$stats['disabled'], 'compte(s) désactivé(s)', 'x', 'slate'],
    ]" />

    @error('user') <p class="mb-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p> @enderror

    {{-- ═══ Filtres ═══ --}}
    <div class="card mb-6 space-y-4 p-4 sm:p-5">
        <form method="GET" class="flex flex-col gap-3 sm:flex-row">
            @if ($filters['role'])<input type="hidden" name="role" value="{{ $filters['role'] }}">@endif
            @if ($filters['statut'])<input type="hidden" name="statut" value="{{ $filters['statut'] }}">@endif
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nom, e-mail, fonction…" class="field !rounded-2xl !pl-12">
            </div>
            <button type="submit" class="btn-primary">Rechercher</button>
        </form>
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex max-w-full self-start overflow-x-auto rounded-2xl bg-slate-100 p-1 [scrollbar-width:none]" role="tablist">
                @foreach ($tabs as $key => [$label, $count])
                    <a href="{{ route('admin.users.index', $keep(['statut' => $key])) }}" @class(['rounded-xl px-3 py-1.5 text-sm font-medium whitespace-nowrap transition sm:px-4', 'bg-white text-ink shadow-sm' => (string) $filters['statut'] === (string) $key, 'text-slate-500 hover:text-ink' => (string) $filters['statut'] !== (string) $key])>{{ $label }} <span class="text-xs opacity-60">{{ $count }}</span></a>
                @endforeach
            </div>
            <div class="-mx-4 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
                <a href="{{ route('admin.users.index', $keep(['role' => null])) }}" @class(['shrink-0 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => ! $filters['role'], 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' => $filters['role']])>Tous les rôles</a>
                @foreach ($roles as $r)
                    @php [$soft, $txt, $solid] = $r->colors(); @endphp
                    <a href="{{ route('admin.users.index', $keep(['role' => $r->id])) }}" @class(['flex shrink-0 items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ring-inset', 'bg-brand-950 text-white ring-brand-950' => $filters['role'] === $r->id, 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' => $filters['role'] !== $r->id])>
                        <span class="size-2 rounded-full {{ $solid }}"></span>{{ $r->name }} <span class="opacity-60">{{ $r->users_count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ═══ Cartes ═══ --}}
    @if ($users->isEmpty())
        <x-admin.empty icon="users" title="Aucun compte ne correspond" text="Changez les filtres, ou invitez un nouveau membre.">
            <a href="{{ route('admin.users.index') }}" class="btn-outline">Voir tout le monde</a>
        </x-admin.empty>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($users as $u)
                @php
                    [$soft, $txt, $solid] = $u->role?->colors() ?? \App\Support\PermissionCatalog::color('slate');
                    [$statusLabel, $statusTone, $statusDot] = $u->statusMeta();
                @endphp
                <article @class(['card group relative flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-xl', 'opacity-70' => ! $u->is_active])>
                    <div class="relative h-20 {{ $soft }}">
                        <div class="bg-dots absolute inset-0 opacity-50"></div>
                        <span class="absolute top-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-semibold backdrop-blur {{ $statusTone }}"><span class="size-1.5 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}</span>
                    </div>
                    <div class="flex flex-1 flex-col px-5 pb-5">
                        <a href="{{ route('admin.users.show', $u) }}" class="relative -mt-10 self-start">
                            <x-admin.avatar :user="$u" size="size-20" text="text-2xl" class="ring-4 ring-white shadow-lg" />
                            @if ($u->is_active && ! $u->isPending() && $u->last_login_at?->gt(now()->subDay()))
                                <span class="absolute right-1 bottom-1 size-4 rounded-full bg-green-500 ring-2 ring-white" title="Connecté ces dernières 24 h"></span>
                            @endif
                        </a>
                        <div class="mt-3 flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('admin.users.show', $u) }}" class="flex items-center gap-2 font-display text-lg leading-tight font-semibold text-ink hover:text-brand-700">
                                    <span class="truncate">{{ $u->name }}</span>
                                    @if ($u->is($me))<span class="shrink-0 rounded-full bg-brand-950 px-2 py-0.5 font-sans text-[10px] font-semibold text-white">Vous</span>@endif
                                </a>
                                <p class="truncate text-sm text-slate-500">{{ $u->job_title ?: 'Fonction non précisée' }}</p>
                            </div>
                        </div>
                        <span class="mt-3 inline-flex items-center gap-1.5 self-start rounded-full px-3 py-1 text-xs font-semibold {{ $soft }} {{ $txt }}"><x-icon name="shield" class="size-3.5" /> {{ $u->roleLabel() }}</span>
                        <ul class="mt-4 space-y-1.5 text-sm text-slate-600">
                            <li class="flex items-center gap-2 truncate"><x-icon name="mail" class="size-4 shrink-0 text-slate-400" /> <span class="truncate">{{ $u->email }}</span></li>
                            @if ($u->phone)<li class="flex items-center gap-2"><x-icon name="phone" class="size-4 shrink-0 text-slate-400" /> {{ $u->phone }}</li>@endif
                        </ul>
                        <div class="mt-auto flex items-center justify-between gap-2 border-t border-slate-100 pt-4 mt-5">
                            <span class="text-xs text-slate-500">
                                @if ($u->last_login_at) Vu {{ $u->last_login_at->diffForHumans() }} @elseif ($u->isPending()) Invité {{ $u->created_at->diffForHumans() }} @else Jamais connecté @endif
                            </span>
                            <span class="flex items-center gap-1">
                                <a href="{{ route('admin.users.show', $u) }}" class="btn-outline !px-3.5 !py-1.5 text-xs">Voir</a>
                                @can('utilisateurs-gerer')
                                    <details class="relative">
                                        <summary class="flex size-8 cursor-pointer list-none items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 [&::-webkit-details-marker]:hidden" aria-label="Plus d'actions">⋯</summary>
                                        <div class="absolute right-0 bottom-full z-20 mb-2 w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1.5 text-sm shadow-xl">
                                            <a href="{{ route('admin.users.edit', $u) }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-slate-50"><x-icon name="pencil" class="size-4 text-slate-400" /> Modifier</a>
                                            @if ($u->is_active)
                                                <form method="POST" action="{{ route('admin.users.invite', $u) }}">@csrf
                                                    <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2 text-left hover:bg-slate-50"><x-icon name="mail" class="size-4 text-slate-400" /> {{ $u->isPending() ? 'Renvoyer l\'invitation' : 'Envoyer un lien de mot de passe' }}</button>
                                                </form>
                                            @endif
                                            @unless ($u->is($me))
                                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf @method('PATCH')
                                                    <button type="submit" @class(['flex w-full items-center gap-2.5 px-4 py-2 text-left hover:bg-slate-50', 'text-red-600' => $u->is_active, 'text-green-700' => ! $u->is_active])><x-icon :name="$u->is_active ? 'x' : 'check'" class="size-4" /> {{ $u->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                                                </form>
                                            @endunless
                                        </div>
                                    </details>
                                @endcan
                            </span>
                        </div>
                    </div>
                </article>
            @endforeach

            @can('utilisateurs-gerer')
                <a href="{{ route('admin.users.create') }}" class="flex min-h-64 flex-col items-center justify-center gap-3 rounded-3xl border-2 border-dashed border-slate-300 p-6 text-center text-slate-500 transition hover:border-brand-400 hover:bg-white hover:text-brand-700">
                    <span class="flex size-14 items-center justify-center rounded-full bg-white text-2xl shadow-sm ring-1 ring-slate-200">+</span>
                    <span class="font-semibold">Inviter un membre</span>
                    <span class="max-w-52 text-xs">Il reçoit un e-mail et choisit lui-même son mot de passe.</span>
                </a>
            @endcan
        </div>
    @endif
</x-layouts.admin>
