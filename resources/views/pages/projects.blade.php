<x-layouts.site title="Nos réalisations" description="Sites de commande en ligne, applications métiers, logiciels de gestion : découvrez les projets réalisés par Eden Performances pour des entreprises au Sénégal.">
    <x-page-hero eyebrow="Portfolio" title="Des projets concrets, utilisés chaque jour" lead="Sites de commande, applications métiers, logiciels de gestion : découvrez comment nous aidons nos clients à vendre, gérer et décider plus vite." :crumbs="[['label' => 'Réalisations']]" />

    <section class="section">
        <div class="container-page">
            @if ($projects->isEmpty())
                <p class="card p-10 text-center">Nos études de cas arrivent bientôt.</p>
            @else
                <div class="grid gap-x-8 gap-y-14 md:grid-cols-2">
                    @foreach ($projects as $project)
                        <x-project-card :project="$project" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <x-cta-band title="Et si votre projet était le prochain ?" />
</x-layouts.site>
