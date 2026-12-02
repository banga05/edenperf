<x-layouts.admin title="Permissions">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Rôles & permissions</h1>
            <p class="mt-1 text-sm text-slate-500">Vue d'ensemble : qui peut faire quoi. Pour changer les droits d'un rôle, cliquez sur son nom.</p>
        </div>
        @can('roles-gerer')<a href="{{ route('admin.roles.create') }}" class="btn-accent">+ Nouveau rôle</a>@endcan
    </x-slot:header>

    <nav class="mb-6 inline-flex rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-200">
        <a href="{{ route('admin.roles.index') }}" class="rounded-xl px-4 py-2 text-sm font-medium text-slate-600 hover:text-ink">Rôles <span class="opacity-60">{{ $roles->count() }}</span></a>
        <a href="{{ route('admin.permissions.index') }}" class="rounded-xl bg-brand-950 px-4 py-2 text-sm font-semibold text-white">Permissions <span class="opacity-60">{{ $permissions->count() }}</span></a>
    </nav>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="sticky top-0 z-10 bg-white">
                    <tr class="border-b border-slate-200">
                        <th class="px-5 py-4 font-semibold text-slate-500">Permission</th>
                        @foreach ($roles as $r)
                            @php [$soft, $txt, $solid] = $r->colors(); @endphp
                            <th class="w-28 px-2 py-4 text-center">
                                @can('roles-gerer')
                                    <a href="{{ route('admin.roles.edit', $r) }}" class="inline-flex flex-col items-center gap-1.5 rounded-xl px-2 py-1 hover:bg-slate-50" title="Modifier le rôle {{ $r->name }}">
                                @else
                                    <span class="inline-flex flex-col items-center gap-1.5 px-2 py-1">
                                @endcan
                                    <span class="size-3 rounded-full {{ $solid }}"></span>
                                    <span class="text-xs leading-tight font-semibold text-ink">{{ $r->name }}</span>
                                    <span class="text-[10px] font-normal text-slate-400">{{ $r->users_count }} membre(s)</span>
                                @can('roles-gerer')</a>@else</span>@endcan
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($catalog as $category => [$icon, $intro, $perms])
                        <tr class="bg-slate-50/80">
                            <td colspan="{{ $roles->count() + 1 }}" class="px-5 py-2.5">
                                <span class="flex items-center gap-2 text-xs font-semibold tracking-wide text-slate-600 uppercase"><x-icon :name="$icon" class="size-4 text-brand-600" /> {{ $category }} <span class="font-normal tracking-normal normal-case text-slate-400">— {{ $intro }}</span></span>
                            </td>
                        </tr>
                        @foreach ($perms as $slug => $d)
                            @php $p = $permissions[$slug] ?? null; @endphp
                            @continue(! $p)
                            <tr class="border-b border-slate-100 align-top hover:bg-brand-50/30">
                                <td class="px-5 py-3.5">
                                    <details class="group">
                                        <summary class="cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                                            <span class="flex items-center gap-2 font-medium text-ink">{{ $p->name }}
                                                @can('roles-gerer')<x-icon name="pencil" class="size-3.5 text-slate-300 opacity-0 transition group-hover:opacity-100" />@endcan
                                            </span>
                                            <span class="block text-xs text-slate-500">{{ $p->description }}</span>
                                            <code class="mt-1 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">{{ $slug }}</code>
                                        </summary>
                                        @can('roles-gerer')
                                            <form method="POST" action="{{ route('admin.permissions.update', $p) }}" class="mt-3 space-y-2 rounded-2xl bg-slate-50 p-3" data-once>
                                                @csrf @method('PUT')
                                                <input name="name" class="field !py-2 text-sm" value="{{ $p->name }}" maxlength="120" required aria-label="Nom">
                                                <textarea name="description" rows="2" class="field !py-2 text-sm" maxlength="300" aria-label="Description">{{ $p->description }}</textarea>
                                                <button type="submit" class="btn-primary !py-2 text-xs">Enregistrer</button>
                                            </form>
                                        @endcan
                                    </details>
                                </td>
                                @foreach ($roles as $r)
                                    @php $has = $r->isAdmin() || $p->roles->contains('id', $r->id); @endphp
                                    <td class="px-2 py-3.5 text-center">
                                        @if ($has)
                                            <span class="mx-auto flex size-7 items-center justify-center rounded-full {{ $r->isAdmin() ? 'bg-accent-100 text-accent-600' : 'bg-green-100 text-green-700' }}" title="{{ $r->name }} : oui"><x-icon name="check" class="size-4" /></span>
                                        @else
                                            <span class="mx-auto block h-0.5 w-3 rounded bg-slate-200" title="{{ $r->name }} : non"></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6 flex items-start gap-3 rounded-2xl bg-brand-50/60 p-5 text-sm text-slate-700">
        <x-icon name="sparkles" class="mt-0.5 size-5 shrink-0 text-brand-600" />
        <p>Les permissions correspondent aux écrans et aux actions du back-office : elles sont fixes, mais vous pouvez <strong>renommer</strong> une permission ou préciser sa description (cliquez dessus). Les coches orange de l'Administrateur sont automatiques.</p>
    </div>
</x-layouts.admin>
