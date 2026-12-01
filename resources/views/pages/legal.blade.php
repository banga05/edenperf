<x-layouts.site title="Mentions légales" description="Mentions légales du site edenperf.com, édité par Eden Performances SARL à Dakar.">
    <x-page-hero title="Mentions légales" lead="Informations légales sur l'éditeur et l'hébergeur du site." :crumbs="[['label' => 'Mentions légales']]" />
    <section class="container-page max-w-3xl py-16 sm:py-20">
        <div class="prose-eden">{{ \App\Support\Site::markdown($site['legal_page']['body']) }}</div>
    </section>
</x-layouts.site>
