<x-layouts.site title="Politique de confidentialité" description="Comment Eden Performances collecte, utilise et protège les données personnelles transmises via edenperf.com.">
    <x-page-hero title="Politique de confidentialité" lead="Comment nous collectons, utilisons et protégeons vos données personnelles." :crumbs="[['label' => 'Politique de confidentialité']]" />
    <section class="container-page max-w-3xl py-16 sm:py-20">
        <div class="prose-eden">{{ \App\Support\Site::markdown($site['privacy_page']['body']) }}</div>
    </section>
</x-layouts.site>
