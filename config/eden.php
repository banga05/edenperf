<?php

/*
|--------------------------------------------------------------------------
| Contenu du site Eden Performances
|--------------------------------------------------------------------------
| - "settings"      : valeurs PAR DÉFAUT des paramètres et des textes des pages.
|   Tout est modifiable depuis le back-office (table settings) : ces valeurs
|   ne servent que tant que rien n'a été enregistré.
| - "default_poles" : pôles créés à l'installation (migration des pôles).
|   Ensuite, les pôles vivent en base (table poles) et se gèrent au back-office.
*/

return [

    'settings' => [
        'company_name' => 'Eden Performances',
        'legal_name' => 'Eden Performances SARL',
        'slogan' => 'La qualité du service, notre priorité',
        'phone' => '+221 78 383 91 62',
        'whatsapp' => '221783839162', // format international sans + ni espaces (wa.me)
        'email' => 'contact@edenperf.com',
        'notification_email' => 'contact@edenperf.com', // reçoit les alertes de nouvelles demandes
        'address' => 'Immeuble 63F, Fass Delorme',
        'city' => 'Dakar',
        'country' => 'Sénégal',
        'geo' => ['lat' => 14.6823, 'lng' => -17.4507],
        'opening_hours' => 'Lundi – samedi, 9 h – 19 h',
        'facebook' => 'https://web.facebook.com/Eden.Performances.Officiel/',
        'instagram' => 'https://www.instagram.com/Eden.Performances.Officiel/',
        'rccm' => 'SNDKR2021B24125',
        'ninea' => '008722911',
        // Numéros qui reçoivent le paiement des modèles payants (vide = « nous vous contactons »)
        'payment_wave' => null,
        'payment_orange_money' => null,
        // Formations : part à régler en ligne pour réserver (en %, vide = la totalité)
        'training_deposit_percent' => null,
        // Commandes / inscriptions non payées : rappel au client après X heures, annulation après X jours (vide = jamais)
        'unpaid_reminder_hours' => 24,
        'unpaid_cancel_days' => 7,
        // Devis PDF : durée de validité (jours) et conditions imprimées en bas du devis
        'estimate_valid_days' => 30,
        // Attestations de formation : signataire imprimé sous « Pour Eden Performances »
        'certificate_signatory' => 'La Direction',
        'estimate_terms' => "Acompte de 50 % à la commande, solde à la livraison.\nPaiement par Wave, Orange Money, virement ou espèces.\nMontants en francs CFA (F CFA).",
        // Factures : délai de paiement (jours après l'émission) et conditions imprimées
        'invoice_due_days' => 15,
        'invoice_terms' => "Paiement par Wave, Orange Money, virement ou espèces.\nMontants en francs CFA (F CFA).",
        'founded_year' => 2021,

        // ─── Messages tout prêts (fiches demande / inscription du back-office) ───
        // « for » : devis, inscription ou tous. Variables : {prenom} {nom} {structure}
        // {sujet} (pôle ou formation) {session} {telephone} {adresse} {site} {signature}
        'message_templates' => [
            ['for' => 'devis', 'label' => 'Premier contact', 'text' => "Bonjour {prenom},\n\nIci Eden Performances. Merci pour votre demande concernant « {sujet} ».\nSeriez-vous disponible pour un court échange afin de préciser votre besoin ? Dites-moi le moment qui vous arrange.\n\n{signature}"],
            ['for' => 'devis', 'label' => 'Pas de réponse', 'text' => "Bonjour {prenom},\n\nJ'ai essayé de vous joindre au sujet de votre demande « {sujet} ». Vous pouvez me répondre ici dès que vous êtes disponible.\n\n{signature}"],
            ['for' => 'devis', 'label' => 'Devis envoyé', 'text' => "Bonjour {prenom},\n\nJe vous ai transmis notre proposition pour « {sujet} ». N'hésitez pas si vous avez des questions : nous pouvons en parler par téléphone ou ici sur WhatsApp.\n\n{signature}"],
            ['for' => 'devis', 'label' => 'Relance du devis', 'text' => "Bonjour {prenom},\n\nJe reviens vers vous au sujet de notre proposition pour « {sujet} ». Avez-vous pu la consulter ? Je reste disponible pour l'adapter à votre besoin ou à votre budget.\n\n{signature}"],
            ['for' => 'inscription', 'label' => "Confirmation d'inscription", 'text' => "Bonjour {prenom},\n\nVotre inscription à la formation « {sujet} » ({session}) est bien enregistrée. Pour la confirmer définitivement, pouvons-nous convenir des modalités de règlement ?\n\n{signature}"],
            ['for' => 'inscription', 'label' => 'Rappel avant la session', 'text' => "Bonjour {prenom},\n\nPetit rappel : la formation « {sujet} » a lieu {session}.\nAdresse : {adresse}.\nÀ très bientôt !\n\n{signature}"],
            ['for' => 'inscription', 'label' => "Liste d'attente", 'text' => "Bonjour {prenom},\n\nLa session de la formation « {sujet} » est complète. Vous êtes sur liste d'attente : nous vous prévenons dès qu'une place se libère ou qu'une nouvelle date est fixée.\n\n{signature}"],
        ],

        // Logos clients affichés dans « Ils nous font confiance »
        'clients' => [
            ['name' => 'Restaurant Chez Sarah', 'logo' => 'images/clients/chez-sarah.png'],
            ['name' => 'Ets Keur Khady Niane', 'logo' => 'images/clients/keur-khady-niane.png'],
        ],

        // Chiffres clés (PROVISOIRES — à confirmer par le propriétaire)
        'stats' => [
            ['value' => '5', 'suffix' => ' ans', 'label' => "d'expérience à Dakar"],
            ['value' => '30', 'suffix' => '+', 'label' => 'projets livrés'],
            ['value' => '150', 'suffix' => '+', 'label' => 'personnes formées'],
            ['value' => '98', 'suffix' => ' %', 'label' => 'clients satisfaits'],
        ],

        // ─── Référencement (Google, partage sur les réseaux) ───
        'seo' => [
            'title' => 'Eden Performances — Sites web, formations et dashboards Excel à Dakar',
            'description' => 'Eden Performances, à Dakar : création de sites et applications web sur mesure, formations informatiques et tableaux de bord Excel pour PME. Devis gratuit.',
            'og_image' => 'images/og-eden-performances.jpg',
        ],

        // ─── Textes de la page d'accueil ───
        'home' => [
            'hero_badge' => 'Agence digitale & centre de formation à Dakar',
            'hero_title' => 'Des outils numériques qui font grandir votre entreprise.',
            'hero_highlight' => 'grandir',
            'hero_lead' => 'Sites et applications web sur mesure, formations informatiques et tableaux de bord Excel : nous équipons les PME sénégalaises pour vendre plus, gérer mieux et décider vite.',
            'hero_cta' => 'Demander un devis gratuit',
            'hero_cta2' => 'Voir nos réalisations',
            'hero_points' => ['Devis gratuit', 'Réponse sous 24 h'],
            'clients_title' => 'Ils nous font confiance',
            'clients_text' => 'Entreprises, écoles, restaurants…',
            // Photos du bandeau (grande + petite)
            'hero_image' => 'images/photos/accueil-reunion.jpg',
            'hero_image_2' => 'images/photos/accueil-entrepreneuse.jpg',

            // ─── « Pour qui ? » : profils de clients, avec photo ───
            'audience_eyebrow' => 'Pour qui ?',
            'audience_title' => 'Des solutions pensées pour votre activité',
            'audience_lead' => "Commerce, restauration, entreprise ou projet personnel : nous partons de votre quotidien pour vous proposer l'outil ou la formation qui vous fera gagner du temps.",
            'audience_items' => [
                ['image' => 'images/photos/pour-commercants.jpg', 'title' => 'Commerçants & boutiques', 'text' => 'Suivez vos ventes et vos stocks sans effort, vendez en ligne et sur WhatsApp.', 'pole' => 'dashboards'],
                ['image' => 'images/photos/pour-restaurants.jpg', 'title' => 'Restaurants & services', 'text' => 'Commande en ligne, caisse, livraisons : un outil complet, simple à utiliser.', 'pole' => 'web'],
                ['image' => 'images/photos/pour-entreprises.jpg', 'title' => 'PME & organisations', 'text' => 'Applications métiers, tableaux de bord et formation de vos équipes.', 'pole' => 'web'],
                ['image' => 'images/photos/pour-formation.jpg', 'title' => 'Étudiants & salariés', 'text' => 'Excel, Office, programmation : des formations pratiques, du débutant au confirmé.', 'pole' => 'formations'],
            ],

            'services_eyebrow' => 'Nos expertises',
            'services_title' => 'Trois pôles, un seul partenaire pour digitaliser votre activité',
            'services_highlight' => 'digitaliser',
            'services_lead' => 'Nous vous équipons, nous formons vos équipes et nous vous aidons à piloter vos chiffres. Le tout avec un interlocuteur unique, à Dakar.',

            'why_eyebrow' => 'Pourquoi Eden Performances',
            'why_title' => 'Un partenaire proche, exigeant et à votre écoute',
            'why_lead' => "À l'ère du numérique, digitaliser son activité est indispensable pour grandir. Nous proposons des solutions de qualité, accessibles et pensées pour la réalité des entreprises sénégalaises.",
            'why_image' => 'images/photos/equipe.jpg',
            'why_badge' => 'Basés à Dakar',
            'why_items' => [
                ['icon' => 'users', 'title' => 'Accessibilité', 'text' => 'Des services clairs, faciles à utiliser, et une réponse dans la journée.'],
                ['icon' => 'shield', 'title' => 'Qualité', 'text' => 'Un vrai rapport qualité/prix et un travail soigné, testé avant livraison.'],
                ['icon' => 'bolt', 'title' => 'Performance', 'text' => 'Des outils rapides et sécurisés, même sur un petit téléphone.'],
                ['icon' => 'chat', 'title' => 'Accompagnement', 'text' => 'Formation, maintenance et réponses rapides sur WhatsApp.'],
            ],

            'method_eyebrow' => 'Notre méthode',
            'method_title' => 'Simple, transparent, efficace',
            'method_lead' => 'De la première discussion au suivi après livraison, vous savez toujours où en est votre projet.',
            'method_steps' => [
                ['icon' => 'chat', 'title' => 'Écoute', 'text' => 'Un échange (sur place, par téléphone ou WhatsApp) pour comprendre votre activité et vos objectifs.'],
                ['icon' => 'layout', 'title' => 'Proposition', 'text' => 'Un devis clair et détaillé, sans frais cachés. Vous décidez en toute liberté.'],
                ['icon' => 'code', 'title' => 'Réalisation', 'text' => 'Nous avançons par étapes, avec vos retours à chaque livraison.'],
                ['icon' => 'shield', 'title' => 'Suivi', 'text' => 'Formation, maintenance et évolutions : nous restons à vos côtés.'],
            ],

            'testimonials_eyebrow' => 'Témoignages',
            'testimonials_title' => 'Ce que disent nos clients',
            'testimonials_lead' => 'Des entreprises, des écoles et des particuliers qui ont choisi Eden Performances.',

            'faq_title' => 'Vous avez des questions ?',
            'faq_lead' => "Et si la vôtre n'y est pas, écrivez-nous : nous répondons vite.",

            'cta_title' => "Prêt à donner un coup d'accélérateur à votre activité ?",
            'cta_text' => 'Parlez-nous de votre projet. Le premier échange et le devis sont gratuits et sans engagement.',
        ],

        'contact_page' => [
            'title' => 'Parlons de votre projet',
            'lead' => 'Une question, un devis, une inscription ? Écrivez-nous : nous répondons en général dans la journée.',
            'image' => 'images/photos/contact.jpg',
            'form_title' => 'Envoyez-nous votre demande',
        ],

        'blog_page' => [
            'title' => 'Conseils et actualités pour faire grandir votre activité',
            'lead' => 'Sites web, Excel, formation, outils numériques : des articles pratiques pour les entrepreneurs et les PME au Sénégal.',
            'home_title' => 'Dernières publications',
        ],

        'projects_page' => [
            'title' => 'Des projets concrets, utilisés chaque jour',
            'lead' => 'Sites de commande, applications métiers, logiciels de gestion : découvrez comment nous aidons nos clients à vendre, gérer et décider plus vite.',
        ],

        // Pages légales en Markdown. Remplacements automatiques : {raison_sociale}, {adresse},
        // {ville}, {pays}, {rccm}, {ninea}, {telephone}, {email}
        'legal_page' => [
            'body' => <<<'MD'
## Éditeur du site

**{raison_sociale}**, société à responsabilité limitée de droit sénégalais.
Siège : {adresse}, {ville}, {pays}.
RCCM : {rccm} — NINEA : {ninea}.
Téléphone : {telephone} — E-mail : {email}.

Directeur de la publication : le gérant de {raison_sociale}.

## Hébergement

Le site est hébergé par 20i Ltd (Royaume-Uni), via son revendeur HostMaria.

## Propriété intellectuelle

L'ensemble des contenus de ce site (textes, logo, illustrations, mise en page) est la propriété de {raison_sociale}, sauf mention contraire. Les photos d'illustration proviennent de la banque d'images libre de droits Unsplash. Toute reproduction sans autorisation écrite est interdite.

## Responsabilité

{raison_sociale} s'efforce de fournir des informations exactes et à jour, sans pouvoir en garantir l'exhaustivité. Les liens vers des sites tiers sont fournis à titre indicatif.
MD,
        ],

        'privacy_page' => [
            'body' => <<<'MD'
{raison_sociale} attache une grande importance à la protection de vos données personnelles, conformément à la loi sénégalaise n° 2008-12 du 25 janvier 2008 sur la protection des données à caractère personnel.

## Données collectées

Lorsque vous remplissez un formulaire (demande de devis, inscription, contact), nous collectons : votre nom, votre numéro de téléphone / WhatsApp, et le cas échéant votre e-mail, le nom de votre structure et les informations que vous décrivez dans votre message. Nous notons aussi la façon dont vous êtes arrivé sur le site (par exemple : recherche Google, lien partagé sur Facebook ou WhatsApp) et la première page consultée, afin de savoir quels canaux nous font connaître.

## Utilisation

- répondre à votre demande et vous recontacter (téléphone, WhatsApp, e-mail) ;
- établir un devis, organiser une formation ou réaliser une prestation ;
- assurer le suivi de la relation commerciale.

Vos données ne sont **jamais vendues ni cédées** à des tiers.

## Durée de conservation

Les données des demandes sont conservées au maximum 3 ans après le dernier contact, puis supprimées.

## Cookies

Ce site utilise uniquement des cookies techniques nécessaires à son fonctionnement (session, sécurité des formulaires). Aucun cookie publicitaire ni de pistage n'est déposé.

## Vos droits

Vous pouvez demander l'accès, la rectification ou la suppression de vos données en écrivant à {email} ou au {telephone}. Vous pouvez également saisir la Commission de protection des données personnelles (CDP) du Sénégal.
MD,
        ],
    ],

    // Pôles créés à l'installation (voir la migration create_poles_table)
    'default_poles' => [

        'web' => [
            'name' => 'Sites & applications web',
            'short' => 'Sites web',
            'slug' => 'creation-sites-web',
            'icon' => 'code',
            'image' => 'images/photos/web.jpg',
            'image_alt' => "Équipe en réunion de projet autour d'ordinateurs portables",
            'color' => 'blue',
            'meta_title' => 'Création de sites web et applications sur mesure à Dakar',
            'meta_description' => 'Eden Performances conçoit des sites vitrines, sites de commande en ligne et applications web sur mesure pour les entreprises au Sénégal : back-office, paiement, WhatsApp, référencement.',
            'headline' => 'Des sites et applications web qui font tourner votre activité',
            'tagline' => 'Sites vitrines, commande en ligne, back-office, applications métiers : nous concevons des outils sur mesure, rapides sur téléphone et simples à gérer au quotidien.',
            'excerpt' => 'Sites vitrines, commande en ligne et applications métiers sur mesure, avec back-office simple à utiliser.',
            'offers' => [
                ['title' => 'Site vitrine professionnel', 'text' => 'Présentez votre entreprise, vos services et vos réalisations avec un site rapide, bien référencé sur Google et facile à mettre à jour.'],
                ['title' => 'Commande & vente en ligne', 'text' => 'Catalogue, panier, commande sur WhatsApp ou paiement mobile (Wave, Orange Money) : vendez 24 h/24, même depuis un téléphone.'],
                ['title' => 'Applications métiers', 'text' => 'Gestion des stocks, de la caisse, des clients, des élèves ou des livreurs : un outil taillé pour votre façon de travailler.'],
                ['title' => 'Back-office simple', 'text' => 'Vous gérez vous-même vos contenus, commandes et statistiques depuis votre téléphone, sans compétence technique.'],
                ['title' => 'Référencement (SEO)', 'text' => 'Structure, vitesse et contenus pensés pour apparaître sur Google quand vos clients vous cherchent à Dakar et ailleurs.'],
                ['title' => 'Hébergement & maintenance', 'text' => 'Nom de domaine, hébergement, sauvegardes, sécurité et mises à jour : nous restons à vos côtés après la mise en ligne.'],
            ],
            'process' => [
                ['title' => 'Écoute & cahier des charges', 'text' => 'Un entretien pour comprendre votre activité, vos clients et vos objectifs, puis un document clair des fonctionnalités.'],
                ['title' => 'Maquette & devis', 'text' => 'Vous validez le design et le prix avant tout développement. Pas de mauvaise surprise.'],
                ['title' => 'Développement par étapes', 'text' => 'Vous testez au fur et à mesure et donnez votre avis à chaque livraison.'],
                ['title' => 'Mise en ligne & suivi', 'text' => 'Formation à votre back-office, mise en ligne, puis maintenance et évolutions.'],
            ],
            'form_title' => 'Parlez-nous de votre projet web',
            'form' => [
                ['name' => 'project_type', 'label' => 'Type de projet', 'type' => 'select', 'required' => true, 'options' => [
                    'vitrine' => 'Site vitrine',
                    'ecommerce' => 'Vente / commande en ligne',
                    'application' => 'Application web sur mesure',
                    'mobile' => 'Application mobile',
                    'refonte' => "Refonte d'un site existant",
                    'autre' => 'Autre',
                ]],
                ['name' => 'budget', 'label' => 'Budget envisagé', 'type' => 'select', 'required' => false, 'options' => [
                    'moins_500k' => 'Moins de 500 000 FCFA',
                    '500k_1500k' => '500 000 – 1 500 000 FCFA',
                    '1500k_3m' => '1 500 000 – 3 000 000 FCFA',
                    'plus_3m' => 'Plus de 3 000 000 FCFA',
                    'inconnu' => 'Je ne sais pas encore',
                ]],
                ['name' => 'deadline', 'label' => 'Délai souhaité', 'type' => 'select', 'required' => false, 'options' => [
                    'urgent' => "Moins d'un mois",
                    '1_3_mois' => '1 à 3 mois',
                    'flexible' => 'Flexible',
                ]],
            ],
        ],

        'formations' => [
            'name' => 'Formations informatiques',
            'short' => 'Formations',
            'slug' => 'formations-informatiques',
            'icon' => 'academic',
            'image' => 'images/photos/formations.jpg',
            'image_alt' => 'Formatrice accompagnant un apprenant sur ordinateur',
            'color' => 'orange',
            'meta_title' => 'Formations informatiques à Dakar : Excel, pack Office, programmation',
            'meta_description' => 'Formations pratiques à Dakar pour particuliers et entreprises : pack Office, Excel et tableaux de bord, algorithmique, programmation, développement web et bases de données.',
            'headline' => 'Des formations pratiques pour gagner en compétences, vite',
            'tagline' => 'Pack Office, Excel avancé, programmation, développement web : des modules concrets, du niveau débutant à avancé, en petit groupe, en entreprise ou à distance.',
            'excerpt' => 'Pack Office, Excel tableaux de bord, programmation et web : des modules pratiques, du débutant à l\'avancé.',
            'offers' => [
                ['title' => 'Pack Office', 'text' => 'Word, Excel, PowerPoint, Publisher : maîtrisez les outils du bureau, par modules, du niveau débutant au niveau avancé.'],
                ['title' => 'Excel : tableaux de bord pour PME', 'text' => 'Tableaux croisés, formules clés, graphiques et tableaux de bord pour piloter ventes, stocks et trésorerie.'],
                ['title' => 'Algorithmique & programmation', 'text' => 'Apprendre à raisonner comme un développeur et écrire ses premiers programmes, à votre rythme.'],
                ['title' => 'Développement web', 'text' => 'HTML, CSS, PHP, bases de données : créez votre propre site web dynamique, étape par étape.'],
                ['title' => 'Bases de données', 'text' => 'Concevoir, interroger et administrer une base de données (SQL) pour vos applications ou votre activité.'],
                ['title' => 'Formation en entreprise', 'text' => 'Un programme adapté à vos équipes et à vos fichiers réels, dans vos locaux ou à distance.'],
            ],
            'process' => [
                ['title' => 'Évaluation du niveau', 'text' => 'Un échange rapide pour connaître votre niveau et vos objectifs.'],
                ['title' => 'Programme adapté', 'text' => 'Modules, durée et planning définis selon vos besoins et vos disponibilités.'],
                ['title' => 'Pratique avant tout', 'text' => 'Exercices sur des cas réels : vous repartez avec des fichiers et des réflexes utiles.'],
                ['title' => 'Suivi après formation', 'text' => 'Supports de cours et réponses à vos questions après la session.'],
            ],
            'form_title' => 'Demande d\'inscription ou de renseignement',
            'form' => [
                ['name' => 'training', 'label' => 'Formation souhaitée', 'type' => 'select', 'required' => true, 'options' => [
                    'pack_office' => 'Pack Office (Word, Excel, PowerPoint)',
                    'excel_dashboards' => 'Excel : tableaux de bord pour PME',
                    'algo_prog' => 'Algorithmique & programmation',
                    'web' => 'Développement web',
                    'bdd' => 'Bases de données',
                    'autre' => 'Autre / je ne sais pas',
                ]],
                ['name' => 'format', 'label' => 'Format', 'type' => 'select', 'required' => false, 'options' => [
                    'individuel' => 'Individuel',
                    'groupe' => 'En petit groupe',
                    'entreprise' => 'Pour mon entreprise / mes équipes',
                    'distance' => 'À distance',
                ]],
                ['name' => 'level', 'label' => 'Niveau actuel', 'type' => 'select', 'required' => false, 'options' => [
                    'debutant' => 'Débutant',
                    'intermediaire' => 'Intermédiaire',
                    'avance' => 'Avancé',
                ]],
                ['name' => 'participants', 'label' => 'Nombre de participants', 'type' => 'number', 'required' => false, 'min' => 1, 'max' => 200],
            ],
        ],

        'dashboards' => [
            'name' => 'Dashboards Excel pour PME',
            'short' => 'Dashboards Excel',
            'slug' => 'dashboards-excel-pme',
            'icon' => 'chart',
            'image' => 'images/photos/dashboards.jpg',
            'image_alt' => 'Gérante analysant un tableau de bord sur son ordinateur',
            'color' => 'blue',
            'meta_title' => 'Tableaux de bord Excel sur mesure pour PME au Sénégal',
            'meta_description' => 'Pilotez vos ventes, stocks, trésorerie, clients et RH avec un tableau de bord Excel sur mesure construit à partir de vos fichiers. Devis gratuit, formation incluse sur demande.',
            'headline' => 'Pilotez votre entreprise d\'un coup d\'œil',
            'tagline' => 'Nous transformons vos fichiers Excel (ou vos cahiers) en tableaux de bord clairs : ventes, stocks, trésorerie, clients, RH. Mis à jour en quelques clics, compris en quelques secondes.',
            'excerpt' => 'Ventes, stocks, trésorerie, clients, RH : des tableaux de bord Excel sur mesure, construits à partir de vos fichiers.',
            'offers' => [
                ['title' => 'Ventes & chiffre d\'affaires', 'text' => 'Évolution par jour, mois, produit, vendeur ou point de vente, objectifs et meilleures ventes.'],
                ['title' => 'Stocks', 'text' => 'Entrées, sorties, valeur du stock, alertes de rupture et produits qui dorment.'],
                ['title' => 'Trésorerie', 'text' => 'Encaissements, dépenses, soldes prévisionnels : savoir à l\'avance si le mois sera tendu.'],
                ['title' => 'Clients & créances', 'text' => 'Meilleurs clients, impayés, relances et fidélité, en un seul écran.'],
                ['title' => 'Ressources humaines', 'text' => 'Effectifs, présences, congés et masse salariale suivis simplement.'],
                ['title' => 'Formation incluse', 'text' => 'Nous vous apprenons à mettre à jour et faire évoluer votre tableau de bord vous-même.'],
            ],
            'process' => [
                ['title' => 'Analyse de vos fichiers', 'text' => 'Vous nous envoyez vos données actuelles (Excel, cahier, logiciel) : nous identifions les indicateurs utiles.'],
                ['title' => 'Devis clair', 'text' => 'Un prix fixe selon le nombre de domaines suivis et la complexité de vos données.'],
                ['title' => 'Construction du tableau de bord', 'text' => 'Saisie simplifiée, calculs automatiques, graphiques lisibles, sans macro compliquée.'],
                ['title' => 'Prise en main', 'text' => 'Une séance de formation pour que vous soyez autonome, puis un suivi si besoin.'],
            ],
            'form_title' => 'Demandez votre tableau de bord sur mesure',
            'form' => [
                ['name' => 'domains', 'label' => 'Que voulez-vous suivre ?', 'type' => 'checkboxes', 'required' => true, 'options' => [
                    'ventes' => 'Ventes',
                    'stocks' => 'Stocks',
                    'tresorerie' => 'Trésorerie',
                    'clients' => 'Clients / créances',
                    'rh' => 'Ressources humaines',
                    'autre' => 'Autre',
                ]],
                ['name' => 'current_tools', 'label' => 'Où sont vos données aujourd\'hui ?', 'type' => 'select', 'required' => false, 'options' => [
                    'excel' => 'Fichiers Excel',
                    'cahier' => 'Cahiers / papier',
                    'logiciel' => 'Un logiciel (caisse, gestion…)',
                    'rien' => 'Nulle part pour l\'instant',
                ]],
                ['name' => 'team_size', 'label' => 'Taille de l\'entreprise', 'type' => 'select', 'required' => false, 'options' => [
                    '1_5' => '1 à 5 personnes',
                    '6_20' => '6 à 20 personnes',
                    '21_50' => '21 à 50 personnes',
                    'plus_50' => 'Plus de 50 personnes',
                ]],
                ['name' => 'training', 'label' => 'Souhaitez-vous une formation associée ?', 'type' => 'select', 'required' => false, 'options' => [
                    'oui' => 'Oui',
                    'non' => 'Non',
                    'peut_etre' => 'Peut-être',
                ]],
            ],
        ],
    ],
];
