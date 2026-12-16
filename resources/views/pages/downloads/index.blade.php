@php
    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'itemListElement' => $downloads->values()->map(fn ($d, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => route('downloads.show', $d), 'name' => $d->title])->all(),
    ]];
@endphp
@php
    $anyPaid = $downloads->contains(fn ($d) => $d->isPaid());
@endphp
<x-layouts.site :title="$anyPaid ? 'Modèles Excel pour PME : gratuits et prêts à l\'emploi' : 'Modèles Excel gratuits pour PME à télécharger'" :description="$anyPaid ? 'Modèles Excel pour PME : tableaux de bord de ventes, stocks, trésorerie. Modèles gratuits à télécharger et modèles complets payables par Wave ou Orange Money. Conçus à Dakar.' : 'Téléchargez gratuitement nos modèles Excel pour PME : tableaux de bord de ventes, stocks, trésorerie. Prêts à l\'emploi, conçus par Eden Performances à Dakar.'" :schema="$schema">
    <x-page-hero :eyebrow="$anyPaid ? 'Modèles Excel' : 'Modèles gratuits'" :title="$anyPaid ? 'Des modèles Excel prêts à l\'emploi' : 'Des modèles Excel prêts à l\'emploi, offerts'" :lead="$anyPaid ? 'Des tableaux de bord simples et efficaces pour piloter votre activité : certains offerts, d\'autres plus complets à petit prix, payables par Wave ou Orange Money.' : 'Des tableaux de bord simples et efficaces pour piloter votre activité. Indiquez vos coordonnées et téléchargez-les immédiatement.'" :crumbs="[['label' => 'Modèles Excel']]" />

    <section class="container-page py-16 sm:py-20">
        @if ($downloads->isEmpty())
            <div class="card mx-auto max-w-xl p-10 text-center">
                <span class="icon-tile mx-auto"><x-icon name="download" class="size-6" /></span>
                <h2 class="mt-5 text-2xl font-semibold">Bientôt disponibles</h2>
                <p class="mt-2">Nos premiers modèles arrivent très vite. En attendant, parlons de votre tableau de bord sur mesure.</p>
                <a href="{{ route('contact') }}" class="btn-accent mt-6">Nous contacter <x-icon name="arrow-right" class="size-4" /></a>
            </div>
        @else
            <h2 class="sr-only">Les modèles disponibles</h2>
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($downloads as $download)
                    <x-download-card :download="$download" />
                @endforeach
            </div>
        @endif
    </section>

    <x-cta-band />
</x-layouts.site>
