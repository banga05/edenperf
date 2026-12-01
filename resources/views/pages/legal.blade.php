<x-layouts.site title="Mentions légales" description="Mentions légales du site edenperf.com, édité par Eden Performances SARL à Dakar.">
    <x-page-hero title="Mentions légales" lead="Informations légales sur l'éditeur et l'hébergeur du site." :crumbs="[['label' => 'Mentions légales']]" />
    <section class="container-page max-w-3xl py-16 sm:py-20">
        <div class="prose-eden">
            <h2>Éditeur du site</h2>
            <p>
                <strong>{{ $site['legal_name'] }}</strong>, société à responsabilité limitée de droit sénégalais.<br>
                Siège : {{ $site['address'] }}, {{ $site['city'] }}, {{ $site['country'] }}.<br>
                RCCM : {{ $site['rccm'] }} — NINEA : {{ $site['ninea'] }}.<br>
                Téléphone : {{ $site['phone'] }} — E-mail : <a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a>.
            </p>
            <p>Directeur de la publication : le gérant d'{{ $site['legal_name'] }}.</p>

            <h2>Hébergement</h2>
            <p>Le site est hébergé par 20i Ltd (Royaume-Uni), via son revendeur HostMaria.</p>

            <h2>Propriété intellectuelle</h2>
            <p>L'ensemble des contenus de ce site (textes, logo, illustrations, mise en page) est la propriété d'{{ $site['legal_name'] }}, sauf mention contraire. Les captures d'écran des réalisations sont publiées avec l'accord des clients concernés. Toute reproduction sans autorisation écrite est interdite.</p>

            <h2>Responsabilité</h2>
            <p>{{ $site['company_name'] }} s'efforce de fournir des informations exactes et à jour, sans pouvoir en garantir l'exhaustivité. Les liens vers des sites tiers sont fournis à titre indicatif ; {{ $site['company_name'] }} n'est pas responsable de leur contenu.</p>

            <h2>Données personnelles</h2>
            <p>Consultez notre <a href="{{ route('privacy') }}">politique de confidentialité</a>.</p>
        </div>
    </section>
</x-layouts.site>
