@php
    use App\Support\PermissionCatalog;
    $me = auth()->user();
    $isSelf = $user->is($me);
    [$soft, $txt, $solid] = $user->role?->colors() ?? PermissionCatalog::color('slate');
    [$statusLabel, $statusTone, $statusDot] = $user->statusMeta();
    $total = count(PermissionCatalog::flat());
    $grantedCount = count($granted);
    $device = $user->last_login_agent ? \App\Http\Controllers\Admin\AccountController::device($user->last_login_agent) : null;
@endphp
<x-layouts.admin :title="$user->name">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Utilisateurs</a>
    </div>

    @error('user') <p class="mb-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p> @enderror

    {{-- ═══ Profil ═══ --}}
    <section class="relative isolate overflow-hidden rounded-3xl bg-brand-950 text-white">
        <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
        <div class="absolute -top-28 -right-20 -z-10 size-80 rounded-full {{ $solid }} opacity-40 blur-[100px]"></div>
        <div class="flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-center">
            <div class="relative self-start">
                <x-admin.avatar :user="$user" size="size-24 sm:size-28" text="text-3xl" class="ring-4 ring-white/15 shadow-2xl" />
                <span class="absolute right-1.5 bottom-1.5 size-5 rounded-full ring-4 ring-brand-950 {{ $statusDot }}" title="{{ $statusLabel }}"></span>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-semibold !text-white sm:text-3xl">{{ $user->name }}</h1>
                    @if ($isSelf)<span class="rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-semibold">Vous</span>@endif
                </div>
                <p class="mt-1 text-brand-100/80">{{ $user->job_title ?: 'Fonction non précisée' }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-semibold {{ $txt }}"><x-icon name="shield" class="size-3.5" /> {{ $user->roleLabel() }}</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-semibold {{ $statusTone }}"><span class="size-1.5 rounded-full {{ $statusDot }}"></span>{{ $statusLabel }}</span>
                </div>
                <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-brand-100/80">
                    <a href="mailto:{{ $user->email }}" class="flex items-center gap-2 hover:text-white"><x-icon name="mail" class="size-4" /> {{ $user->email }}</a>
                    @if ($user->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $user->phone) }}" class="flex items-center gap-2 hover:text-white"><x-icon name="phone" class="size-4" /> {{ $user->phone }}</a>@endif
                </div>
            </div>
            @can('utilisateurs-gerer')
                <div class="flex flex-wrap gap-2 lg:flex-col lg:items-stretch">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn bg-white text-brand-950 hover:bg-brand-50"><x-icon name="pencil" class="size-4" /> Modifier</a>
                    @if ($user->is_active)
                        <form method="POST" action="{{ route('admin.users.invite', $user) }}" data-once>@csrf
                            <button type="submit" class="btn w-full border border-white/20 text-white hover:bg-white/10"><x-icon name="mail" class="size-4" /> {{ $user->isPending() ? 'Renvoyer l\'invitation' : 'Lien de mot de passe' }}</button>
                        </form>
                    @endif
                    @unless ($isSelf)
                        <form method="POST" action="{{ route('admin.users.toggle', $user) }}" data-once>@csrf @method('PATCH')
                            <button type="submit" @class(['btn w-full border', 'border-red-300/40 text-red-200 hover:bg-red-500/20' => $user->is_active, 'border-green-300/40 text-green-200 hover:bg-green-500/20' => ! $user->is_active])><x-icon :name="$user->is_active ? 'x' : 'check'" class="size-4" /> {{ $user->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                        </form>
                    @endunless
                </div>
            @endcan
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
        <div class="min-w-0 space-y-6">
            {{-- ═══ Droits d'accès ═══ --}}
            <x-admin.section title="Droits d'accès" icon="shield" :intro="$user->isAdmin() ? 'Administrateur : accès complet à tout le back-office.' : 'Hérités du rôle « '.$user->roleLabel().' ».'">
                <x-slot:aside>
                    @can('roles-voir')@if ($user->role)<a href="{{ route('admin.roles.edit', $user->role) }}" class="hidden shrink-0 text-sm font-semibold text-brand-700 hover:underline sm:block">Modifier le rôle →</a>@endif @endcan
                </x-slot:aside>
                <div class="flex items-center gap-4 rounded-2xl {{ $soft }} p-4">
                    <div class="relative size-14 shrink-0">
                        <svg viewBox="0 0 36 36" class="size-14 -rotate-90"><circle cx="18" cy="18" r="15.5" fill="none" stroke="white" stroke-width="4"/><circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" class="{{ $txt }}" stroke-dasharray="{{ round(97.4 * $grantedCount / max(1, $total), 1) }} 97.4"/></svg>
                        <span class="absolute inset-0 flex items-center justify-center text-xs font-bold {{ $txt }}">{{ round(100 * $grantedCount / max(1, $total)) }}%</span>
                    </div>
                    <div>
                        <p class="font-semibold text-ink">{{ $grantedCount }} permission(s) sur {{ $total }}</p>
                        <p class="text-sm text-slate-600">{{ $user->role?->description ?: 'Rôle sans description.' }}</p>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($catalog as $category => [$icon, $intro, $perms])
                        @php $has = collect(array_keys($perms))->filter(fn ($s) => in_array($s, $granted, true))->count(); @endphp
                        <div @class(['rounded-2xl border p-4', 'border-slate-200 bg-white' => $has, 'border-dashed border-slate-200 bg-slate-50/60' => ! $has])>
                            <p class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-2 text-sm font-semibold {{ $has ? 'text-ink' : 'text-slate-400' }}"><x-icon :name="$icon" class="size-4 {{ $has ? 'text-brand-600' : '' }}" /> {{ $category }}</span>
                                <span class="text-xs {{ $has ? 'text-slate-500' : 'text-slate-400' }}">{{ $has }}/{{ count($perms) }}</span>
                            </p>
                            <ul class="mt-2.5 space-y-1.5">
                                @foreach ($perms as $slug => [$name])
                                    @php $ok = in_array($slug, $granted, true); @endphp
                                    <li @class(['flex items-center gap-2 text-sm', 'text-slate-700' => $ok, 'text-slate-400 line-through decoration-slate-300' => ! $ok])>
                                        <span @class(['flex size-4 shrink-0 items-center justify-center rounded-full', 'bg-green-500 text-white' => $ok, 'bg-slate-200 text-white' => ! $ok])><x-icon :name="$ok ? 'check' : 'x'" class="size-2.5" /></span>{{ $name }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </x-admin.section>

            {{-- ═══ Activité récente ═══ --}}
            <x-admin.section title="Activité récente" icon="clock" intro="Les dernières actions de ce compte dans le back-office.">
                <x-slot:aside>
                    @can('journal-voir')<a href="{{ route('admin.audit.index', ['utilisateur' => $user->id]) }}" class="hidden shrink-0 text-sm font-semibold text-brand-700 hover:underline sm:block">Tout le journal →</a>@endcan
                </x-slot:aside>
                @forelse ($logs as $log)
                    @php [$aLabel, $aTone, $aIcon] = $log->actionMeta(); @endphp
                    <div class="flex items-start gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $aTone }}"><x-icon :name="$aIcon" class="size-4" /></span>
                        <div class="min-w-0 flex-1 border-b border-slate-100 pb-3">
                            <p class="text-sm text-slate-700"><span class="font-semibold text-ink">{{ $aLabel }}</span>@if ($log->module) · {{ $log->module }}@endif @if ($log->subject_label) : <span class="text-slate-600">{{ $log->subject_label }}</span>@endif</p>
                            <p class="text-xs text-slate-400" title="{{ $log->created_at->timezone('Africa/Dakar')->format('d/m/Y H:i') }}">{{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Aucune activité enregistrée pour le moment.</p>
                @endforelse
            </x-admin.section>
        </div>

        {{-- ═══ Colonne latérale ═══ --}}
        <div class="min-w-0 space-y-6">
            <div class="grid grid-cols-3 gap-3">
                @foreach ([[$counts['logins'], 'connexions', 'device'], [$counts['actions'], 'modifications', 'pencil'], [$counts['notes'], 'notes & suivis', 'chat']] as [$n, $l, $i])
                    <div class="card p-3 text-center">
                        <x-icon :name="$i" class="mx-auto size-4 text-brand-600" />
                        <p class="mt-1 font-display text-xl font-semibold text-ink">{{ $n }}</p>
                        <p class="text-[11px] leading-tight text-slate-500">{{ $l }}</p>
                    </div>
                @endforeach
            </div>

            <x-admin.section title="Sécurité" icon="device">
                <dl class="-my-2 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Dernière connexion</dt><dd class="text-right font-medium text-ink">{{ $user->last_login_at ? $user->last_login_at->timezone('Africa/Dakar')->translatedFormat('j M Y, H:i') : '—' }}</dd></div>
                    @if ($device)<div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Appareil</dt><dd class="text-right font-medium text-ink">{{ $device }}</dd></div>@endif
                    @if ($user->last_login_ip)<div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Adresse IP</dt><dd class="font-mono text-xs text-ink">{{ $user->last_login_ip }}</dd></div>@endif
                    <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Mot de passe</dt><dd class="text-right font-medium text-ink">{{ $user->isPending() ? 'Pas encore choisi' : 'Choisi par la personne' }}</dd></div>
                    <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Membre depuis</dt><dd class="text-right font-medium text-ink">{{ $user->created_at->translatedFormat('j F Y') }}</dd></div>
                    @if ($user->inviter)<div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Invité par</dt><dd class="text-right font-medium text-ink">{{ $user->inviter->name }}</dd></div>@endif
                </dl>
            </x-admin.section>

            @can('utilisateurs-supprimer')
                @unless ($isSelf)
                    <div class="flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5">
                        <p class="text-sm text-red-700/80">Préférez « Désactiver » : le compte ne peut plus se connecter, mais son nom reste dans l'historique.</p>
                        <x-admin.delete-button :action="route('admin.users.destroy', $user)" label="Supprimer le compte" confirm="Supprimer définitivement ce compte ?" />
                    </div>
                @endunless
            @endcan
        </div>
    </div>
</x-layouts.admin>
