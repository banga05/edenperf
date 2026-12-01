<?php

/*
|--------------------------------------------------------------------------
| Contenu du site Eden Performances
|--------------------------------------------------------------------------
| - "settings" : valeurs PAR DÉFAUT des paramètres (coordonnées, chiffres clés…).
|   Elles seront modifiables depuis le back-office (table settings).
| - "poles"    : textes de chaque pôle + champs du formulaire de devis adapté.
|   La publication de chaque pôle est réglée par settings.poles_published.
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
        'founded_year' => 2021,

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

        'poles_published' => [
            'web' => true,
            'formations' => true,
            'dashboards' => true,
        ],
    ],

    'poles' => [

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
