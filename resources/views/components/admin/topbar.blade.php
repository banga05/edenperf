@props(['title', 'user', 'unread' => 0, 'dot' => false])
{{-- Barre du haut du back-office : menu (téléphone), fil d'Ariane, rôle, cloche, menu du profil --}}
@php [$soft, $txt, $solid] = $user->role?->colors() ?? \App\Support\PermissionCatalog::color('slate'); @endphp
<header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
    <div class="flex h-16 items-center justify-between gap-3 px-3 sm:px-6 lg:px-8">
        {{-- Gauche --}}
        <div class="flex min-w-0 items-center gap-2">
            <button type="button" data-admin-menu class="relative inline-flex size-10 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 lg:hidden" aria-controls="admin-sidebar" aria-expanded="false">
                <span class="sr-only">Menu</span>
                <x-icon name="menu" class="size-6" />
                @if ($dot)<span class="absolute top-2 right-2 size-2.5 rounded-full bg-accent-500 ring-2 ring-white"></span>@endif
            </button>
            <a href="{{ route('admin.dashboard') }}" class="flex shrink-0 items-center lg:hidden" aria-label="Tableau de bord">
                <img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" class="size-8 rounded-lg">
            </a>
            <nav class="flex min-w-0 items-center gap-2 text-sm text-slate-500" aria-label="Fil d'Ariane">
                <a href="{{ route('admin.dashboard') }}" class="hidden items-center gap-1.5 hover:text-brand-700 lg:flex"><x-icon name="layout" class="size-4 text-slate-400" /> Back-office</a>
                <span class="hidden text-slate-300 lg:inline">/</span>
                <span class="truncate font-semibold text-ink">{{ $title }}</span>
            </nav>
        </div>

        {{-- Droite --}}
        <div class="flex shrink-0 items-center gap-1 sm:gap-2">
            <span class="hidden items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold md:inline-flex {{ $soft }} {{ $txt }}"><x-icon name="shield" class="size-3.5" /> {{ $user->roleLabel() }}</span>

            <a href="{{ route('home') }}" target="_blank" class="hidden size-10 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-brand-700 sm:inline-flex" title="Voir le site" aria-label="Voir le site"><x-icon name="external" class="size-5" /></a>

            {{-- Cloche --}}
            <button type="button" data-notif-bell class="relative inline-flex size-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-brand-700" aria-label="Notifications" title="Notifications">
                <x-icon name="bell" class="size-6" />
                <span data-notif-count @if (! $unread) hidden @endif class="absolute top-1 right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-500 px-1 text-[11px] font-bold text-white ring-2 ring-white">{{ $unread > 99 ? '99+' : $unread }}</span>
            </button>

            <span class="mx-1 hidden h-8 w-px bg-slate-200 sm:block"></span>

            {{-- Menu du profil --}}
            <details class="relative" data-user-menu>
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-xl py-1 pr-2 pl-1 transition hover:bg-slate-100 [&::-webkit-details-marker]:hidden" aria-label="Mon compte">
                    <x-admin.avatar :user="$user" size="size-9" text="text-xs" />
                    <span class="hidden text-left leading-tight md:block">
                        <span class="block max-w-36 truncate text-sm font-semibold text-ink">{{ \Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name }}</span>
                        <span class="block max-w-36 truncate text-[11px] text-slate-500">{{ $user->job_title ?: $user->roleLabel() }}</span>
                    </span>
                    <x-icon name="chevron-down" class="hidden size-4 text-slate-400 transition md:block [details[open]_&]:rotate-180" />
                </summary>
                <div class="absolute right-0 z-50 mt-2 w-72 origin-top-right overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="relative isolate overflow-hidden bg-brand-950 p-4 text-white">
                        <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
                        <div class="absolute -top-10 -right-10 -z-10 size-32 rounded-full {{ $solid }} opacity-50 blur-2xl"></div>
                        <div class="flex items-center gap-3">
                            <x-admin.avatar :user="$user" size="size-12" text="text-base" class="ring-2 ring-white/20" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $user->name }}</p>
                                <p class="truncate text-xs text-brand-100/70">{{ $user->email }}</p>
                            </div>
                        </div>
                        <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold {{ $txt }}"><x-icon name="shield" class="size-3" /> {{ $user->roleLabel() }}</span>
                    </div>
                    <div class="py-1.5 text-sm">
                        <a href="{{ route('admin.account.edit') }}" class="flex items-center gap-3 px-4 py-2.5 text-slate-700 hover:bg-slate-50"><x-icon name="users" class="size-4 text-slate-400" /> Mon profil</a>
                        <a href="{{ route('admin.account.edit') }}#securite" class="flex items-center gap-3 px-4 py-2.5 text-slate-700 hover:bg-slate-50"><x-icon name="shield" class="size-4 text-slate-400" /> Changer mon mot de passe</a>
                        <a href="{{ route('admin.notifications.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-slate-700 hover:bg-slate-50"><x-icon name="bell" class="size-4 text-slate-400" /> <span class="flex-1">Mes notifications</span>@if ($unread)<span class="rounded-full bg-accent-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $unread }}</span>@endif</a>
                        <a href="{{ route('admin.account.edit') }}#connexions" class="flex items-center gap-3 px-4 py-2.5 text-slate-700 hover:bg-slate-50"><x-icon name="device" class="size-4 text-slate-400" /> Mes connexions</a>
                        @can('utilisateurs-voir')
                            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-slate-700 hover:bg-slate-50"><x-icon name="users" class="size-4 text-slate-400" /> Gérer l'équipe</a>
                        @endcan
                    </div>
                    <div class="border-t border-slate-100 p-1.5">
                        <form method="POST" action="{{ route('admin.logout') }}" data-logout>
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50"><x-icon name="arrow-right" class="size-4" /> Se déconnecter</button>
                        </form>
                    </div>
                </div>
            </details>
        </div>
    </div>
</header>
