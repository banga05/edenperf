@php
    $v = $values;
    $host = parse_url(url('/'), PHP_URL_HOST);
    $brand = $site['company_name'] ?? 'Eden Performances';
    $ogImage = \App\Support\Media::url($v['og_image'] ?? null);
    // Bilan : un titre au-delà de 60 caractères ou une description au-delà de 160 risque d'être coupé par Google.
    $rows = collect($overview)->flatten(1);
    $toFix = $rows->filter(fn ($r) => mb_strlen($r['title']) > 60 || mb_strlen($r['desc']) > 160 || mb_strlen($r['desc']) < 50)->count();
@endphp
<x-layouts.admin :title="$def['title']">
    <x-slot:header><x-admin.page-header :def="$def" /></x-slot:header>

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.pages.update', $page) }}" class="max-w-6xl pb-24" data-once data-dirty-form>
        @csrf
        @method('PUT')

        <div class="min-w-0 space-y-6">
            {{-- Accueil dans Google --}}
            <x-admin.section title="Votre site dans Google" icon="search" intro="Le titre et le texte affichés sous votre site dans les résultats de recherche. Ils servent aussi aux pages qui n'ont pas les leurs.">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div class="min-w-0 space-y-5">
                        <label class="block"><span class="field-label">Titre *</span>
                            <input name="title" class="field !text-lg font-semibold" value="{{ old('title', $v['title'] ?? '') }}" required maxlength="160" data-count="60" data-seo-live="title" placeholder="Ex. : Eden Performances : sites web et formations à Dakar">
                            @error('title') <span class="field-error block">{{ $message }}</span> @enderror</label>
                        <label class="block"><span class="field-label">Description *</span>
                            <textarea name="description" rows="4" class="field" required maxlength="300" data-count="155" data-seo-live="desc" placeholder="En une ou deux phrases : ce que vous faites, pour qui, où.">{{ old('description', $v['description'] ?? '') }}</textarea>
                            @error('description') <span class="field-error block">{{ $message }}</span> @enderror</label>
                        <ul class="space-y-2 rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">
                            <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600" /><span><b class="font-semibold text-ink">Nom + métier + ville</b> : c'est ce que les gens tapent dans Google.</span></li>
                            <li class="flex gap-2"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-brand-600" /><span><b class="font-semibold text-ink">Court</b> : 60 caractères pour le titre, 155 pour la description. Au-delà, Google coupe.</span></li>
                            <li class="flex gap-2"><x-icon name="chat" class="mt-0.5 size-4 shrink-0 text-brand-600" /><span><b class="font-semibold text-ink">Une raison de cliquer</b> : « Devis gratuit », « Réponse sous 24 h »…</span></li>
                        </ul>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-2 flex items-center gap-2 text-xs font-semibold tracking-wider text-slate-400 uppercase"><x-icon name="search" class="size-4" /> Aperçu dans Google</p>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 font-[arial,sans-serif]">
                            <div class="flex items-center gap-2.5">
                                <img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" class="size-7 rounded-full border border-slate-200 bg-white p-0.5">
                                <div class="min-w-0 leading-tight">
                                    <p class="truncate text-sm text-[#202124]">{{ $brand }}</p>
                                    <p class="truncate text-xs text-[#4d5156]">https://{{ $host }}</p>
                                </div>
                            </div>
                            <p class="mt-2 line-clamp-2 text-xl leading-snug text-[#1a0dab]" data-seo-out="title">{{ $v['title'] ?? '' }}</p>
                            <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-[#4d5156]" data-seo-out="desc">{{ $v['description'] ?? '' }}</p>
                        </div>
                    </div>
                </div>
            </x-admin.section>

            {{-- Image de partage --}}
            <x-admin.section title="Image de partage" icon="sparkles" accent intro="L'image qui accompagne un lien de votre site sur WhatsApp, Facebook ou LinkedIn (quand la page n'a pas sa propre photo).">
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <x-admin.image-field name="og_image_file" label="Image" :current="$ogImage" aspect="aspect-[1200/630]" help="Idéal : 1200 × 630 pixels, avec votre logo et une phrase courte. JPG, PNG ou WebP, 5 Mo maximum." class="min-w-0 max-w-lg" />
                    <div class="min-w-0">
                        <p class="mb-2 flex items-center gap-2 text-xs font-semibold tracking-wider text-slate-400 uppercase"><x-icon name="whatsapp" class="size-4" /> Aperçu sur WhatsApp</p>
                        <div class="rounded-2xl bg-[#efeae2] p-4">
                            <div class="ml-auto max-w-[19rem] rounded-xl rounded-tr-sm bg-[#d9fdd3] p-1 shadow-sm">
                                <div class="overflow-hidden rounded-lg bg-[#d1f4cc]">
                                    <img src="{{ $ogImage }}" alt="" data-seo-out-img class="aspect-[1200/630] w-full object-cover" @if (! $ogImage) hidden @endif>
                                    <div class="px-3 py-2">
                                        <p class="line-clamp-2 text-sm font-semibold text-[#111b21]" data-seo-out="title">{{ $v['title'] ?? '' }}</p>
                                        <p class="mt-0.5 line-clamp-2 text-xs text-[#54656f]" data-seo-out="desc">{{ $v['description'] ?? '' }}</p>
                                        <p class="mt-1 text-xs text-[#54656f]">{{ $host }}</p>
                                    </div>
                                </div>
                                <p class="px-2 pt-1.5 pb-1 text-sm text-[#027eb5]">https://{{ $host }}</p>
                                <p class="px-2 text-right text-[10px] text-[#667781]">12:04 ✓✓</p>
                            </div>
                        </div>
                    </div>
                </div>
            </x-admin.section>

            {{-- Bilan de toutes les pages --}}
            <x-admin.section title="Toutes vos pages" icon="clipboard" intro="Ce que Google reçoit pour chaque page publiée. Cliquez sur « Corriger » pour changer le titre ou la description d'une page.">
                <x-slot:aside>
                    @if ($rows->isNotEmpty())
                        <span @class(['shrink-0 rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' => $toFix === 0,
                            'bg-amber-50 text-amber-700 ring-1 ring-amber-200' => $toFix > 0])>
                            {{ $toFix === 0 ? 'Tout est bon' : $toFix.' à revoir' }}
                        </span>
                    @endif
                </x-slot:aside>

                @forelse ($overview as $group => $items)
                    @continue(empty($items))
                    <div>
                        <h3 class="mb-2 text-xs font-semibold tracking-wider text-slate-400 uppercase">{{ $group }} <span class="font-normal">· {{ count($items) }}</span></h3>
                        <ul class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200">
                            @foreach ($items as $r)
                                @php
                                    $tl = mb_strlen($r['title']);
                                    $dl = mb_strlen($r['desc']);
                                    $tOk = $tl <= 60;
                                    $dOk = $dl >= 50 && $dl <= 160;
                                @endphp
                                <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[15px] text-[#1a0dab]" title="{{ $r['title'] }}">{{ $r['title'] }}</p>
                                        <p class="mt-0.5 line-clamp-1 text-xs text-slate-500" title="{{ $r['desc'] }}">{{ $r['desc'] ?: 'Pas de description' }}</p>
                                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                                            <span @class(['rounded-full px-2 py-0.5 tabular-nums', 'bg-emerald-50 text-emerald-700' => $tOk, 'bg-amber-50 text-amber-700' => ! $tOk])>
                                                Titre {{ $tl }}/60{{ $tOk ? '' : ' · trop long' }}</span>
                                            <span @class(['rounded-full px-2 py-0.5 tabular-nums', 'bg-emerald-50 text-emerald-700' => $dOk, 'bg-amber-50 text-amber-700' => ! $dOk])>
                                                Description {{ $dl }}/160{{ $dOk ? '' : ($dl < 50 ? ' · trop courte' : ' · un peu longue') }}</span>
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 gap-2">
                                        <a href="{{ $r['url'] }}" target="_blank" class="flex size-9 items-center justify-center rounded-full text-slate-500 ring-1 ring-slate-200 hover:text-brand-700" title="Voir la page" aria-label="Voir la page {{ $r['name'] }}"><x-icon name="external" class="size-4" /></a>
                                        @can($r['can'])
                                            <a href="{{ $r['edit'] }}#google" @class(['btn !py-2 !px-4 text-sm', 'btn-primary' => ! ($tOk && $dOk), 'btn-outline' => $tOk && $dOk])>
                                                <x-icon name="pencil" class="size-4" /> {{ $tOk && $dOk ? 'Modifier' : 'Corriger' }}</a>
                                        @endcan
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Aucune page publiée pour le moment.</p>
                @endforelse
                <p class="text-xs text-slate-500">Les pages Contact, Mentions légales et Confidentialité ont des titres fixes, déjà réglés.</p>
            </x-admin.section>

            {{-- Outils Google --}}
            <x-admin.section title="Outils Google" icon="chart" intro="Pour suivre vos visites depuis Google et apparaître sur Google Maps.">
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['https://search.google.com/search-console', 'search', 'Search Console', 'Vos recherches, clics et erreurs. Envoyez-y le plan du site.'],
                        ['https://business.google.com', 'map', 'Fiche Google Business', 'Votre entreprise sur Google Maps, avec avis et horaires.'],
                        [url('/sitemap.xml'), 'layout', 'Plan du site (sitemap)', 'La liste des pages donnée à Google, mise à jour toute seule.'],
                        ['https://search.google.com/test/rich-results?url='.urlencode(url('/')), 'check', 'Test des résultats enrichis', 'Vérifie les informations lues par Google sur une page.'],
                    ] as [$href, $icon, $t, $d])
                        <a href="{{ $href }}" target="_blank" rel="noopener" class="group flex items-start gap-3 rounded-2xl border border-slate-200 p-4 transition hover:border-brand-300 hover:bg-brand-50/40">
                            <span class="icon-tile !size-9 shrink-0 !rounded-xl"><x-icon :name="$icon" class="size-4" /></span>
                            <span class="min-w-0">
                                <span class="flex items-center gap-1.5 text-sm font-semibold text-ink group-hover:text-brand-700">{{ $t }} <x-icon name="external" class="size-3.5 text-slate-400" /></span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $d }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </x-admin.section>
        </div>

        <x-admin.save-bar label="Enregistrer" />
    </form>
</x-layouts.admin>
