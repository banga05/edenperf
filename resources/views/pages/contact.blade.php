@use('App\Support\Site')
@php
    $mapQuery = rawurlencode($site['address'].', '.$site['city'].', '.$site['country']);
@endphp
<x-layouts.site title="Contact et demande de devis" description="Contactez Eden Performances à Dakar (Fass Delorme) : téléphone, WhatsApp, e-mail ou formulaire. Devis gratuit pour vos sites web, formations et tableaux de bord Excel.">
    <x-page-hero eyebrow="Contact" :title="$site['contact_page']['title']" :lead="$site['contact_page']['lead']" :crumbs="[['label' => 'Contact']]">
        <div class="pb-16 sm:pb-20"></div>
        <x-slot:aside>
            @if ($site['contact_page']['image'])
            <div class="relative mx-auto hidden max-w-xl pb-16 lg:block">
                <div class="overflow-hidden rounded-[2rem] border border-white/15 shadow-2xl shadow-black/40">
                    <img {{ \App\Support\Media::img($site['contact_page']['image'], '(min-width: 1024px) 560px, 100vw', ['alt' => "L'équipe échange autour d'un ordinateur portable"]) }} class="aspect-[4/3] w-full object-cover" fetchpriority="high">
                </div>
                <div class="animate-float absolute top-6 -left-8 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-2xl">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#25D366] text-white"><x-icon name="whatsapp" class="size-5" /></span>
                    <span><span class="block text-sm font-semibold text-ink">Réponse rapide</span><span class="block text-xs text-slate-500">en général dans la journée</span></span>
                </div>
            </div>
            @endif
        </x-slot:aside>
    </x-page-hero>

    <section class="container-page relative z-10 -mt-16 grid gap-10 pb-20 sm:-mt-20 sm:pb-28 lg:grid-cols-[1fr_1.45fr]" id="devis">
        <div class="space-y-4">
            @foreach ([
                ['icon' => 'whatsapp', 'title' => 'WhatsApp', 'text' => 'Le plus rapide pour échanger', 'value' => $site['phone'], 'href' => Site::whatsapp(), 'external' => true, 'tile' => 'bg-[#25D366] text-white shadow-lg shadow-[#25D366]/30'],
                ['icon' => 'phone', 'title' => 'Téléphone', 'text' => $site['opening_hours'], 'value' => $site['phone'], 'href' => Site::tel(), 'external' => false, 'tile' => 'icon-tile'],
                ['icon' => 'mail', 'title' => 'E-mail', 'text' => 'Pour vos documents et cahiers des charges', 'value' => $site['email'], 'href' => 'mailto:'.$site['email'], 'external' => false, 'tile' => 'icon-tile-accent'],
            ] as $c)
                <a href="{{ $c['href'] }}" @if ($c['external']) target="_blank" rel="noopener" @endif class="card card-hover group flex items-center gap-5 p-6">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl {{ $c['tile'] }}"><x-icon :name="$c['icon']" class="size-6" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm text-slate-500">{{ $c['title'] }}</span>
                        <span class="block truncate font-display text-lg font-semibold text-ink">{{ $c['value'] }}</span>
                        <span class="block text-xs text-slate-500">{{ $c['text'] }}</span>
                    </span>
                    <x-icon name="arrow-right" class="size-5 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-brand-700" />
                </a>
            @endforeach

            <div class="card overflow-hidden">
                <div class="flex items-start gap-4 p-6">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-icon name="map" class="size-6" /></span>
                    <span>
                        <span class="block text-sm text-slate-500">Nos bureaux</span>
                        <span class="block font-display text-lg font-semibold text-ink">{{ $site['address'] }}</span>
                        <span class="block text-sm">{{ $site['city'] }}, {{ $site['country'] }}</span>
                    </span>
                </div>
                <iframe title="Carte : Eden Performances à Fass Delorme, Dakar" class="h-64 w-full border-0 grayscale-[30%]"
                        src="https://maps.google.com/maps?q={{ $mapQuery }}&z=15&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>

        <x-quote-form :title="$site['contact_page']['form_title']" />
    </section>

    @if ($faqs->isNotEmpty())
        <section class="section bg-slate-50">
            <div class="container-page max-w-3xl">
                <div class="text-center">
                    <span class="eyebrow">FAQ</span>
                    <h2 class="section-title">Questions fréquentes</h2>
                </div>
                <x-faq :faqs="$faqs" class="mt-12" />
            </div>
        </section>
    @endif
</x-layouts.site>
