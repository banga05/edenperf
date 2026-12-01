<x-layouts.site title="Politique de confidentialité" description="Comment Eden Performances collecte, utilise et protège les données personnelles transmises via edenperf.com.">
    <x-page-hero title="Politique de confidentialité" lead="Comment nous collectons, utilisons et protégeons vos données personnelles." :crumbs="[['label' => 'Politique de confidentialité']]" />
    <section class="container-page max-w-3xl py-16 sm:py-20">
        <div class="prose-eden">
            <p>{{ $site['legal_name'] }} attache une grande importance à la protection de vos données personnelles, conformément à la loi sénégalaise n° 2008-12 du 25 janvier 2008 sur la protection des données à caractère personnel.</p>

            <h2>Données collectées</h2>
            <p>Lorsque vous remplissez un formulaire (demande de devis, inscription, contact), nous collectons : votre nom, votre numéro de téléphone / WhatsApp, et le cas échéant votre e-mail, le nom de votre structure et les informations que vous décrivez dans votre message.</p>

            <h2>Utilisation</h2>
            <ul>
                <li>répondre à votre demande et vous recontacter (téléphone, WhatsApp, e-mail) ;</li>
                <li>établir un devis, organiser une formation ou réaliser une prestation ;</li>
                <li>assurer le suivi de la relation commerciale.</li>
            </ul>
            <p>Vos données ne sont <strong>jamais vendues ni cédées</strong> à des tiers.</p>

            <h2>Durée de conservation</h2>
            <p>Les données des demandes sont conservées au maximum 3 ans après le dernier contact, puis supprimées.</p>

            <h2>Cookies</h2>
            <p>Ce site utilise uniquement des cookies techniques nécessaires à son fonctionnement (session, sécurité des formulaires). Aucun cookie publicitaire ni de pistage n'est déposé.</p>

            <h2>Vos droits</h2>
            <p>Vous pouvez demander l'accès, la rectification ou la suppression de vos données en écrivant à <a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a> ou au {{ $site['phone'] }}. Vous pouvez également saisir la Commission de protection des données personnelles (CDP) du Sénégal.</p>
        </div>
    </section>
</x-layouts.site>
