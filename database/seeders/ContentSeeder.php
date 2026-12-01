<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Project;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/**
 * Contenu de départ (repris de l'ancien edenperf.com + textes provisoires).
 * Idempotent : peut être relancé sans doublons ni écraser ce qui a été modifié au back-office.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        // Pôle livraison retiré pour le moment (décision du 2026-12-01)
        Testimonial::where('pole', 'livraison')->delete();
        Faq::where('pole', 'livraison')->delete();

        $this->testimonials();
        $this->faqs();
        $this->projects();
        $this->call(BlogSeeder::class);
        $this->call(TrainingSeeder::class);
    }

    private function testimonials(): void
    {
        $items = [
            [
                'name' => 'Ets Keur Khady Niane',
                'role' => 'Établissement scolaire, Guédiawaye',
                'pole' => 'web',
                'logo' => 'images/clients/keur-khady-niane.png',
                'quote' => "Eden Performances dispose d'une équipe d'ingénieurs très compétents qui nous a aidés à mettre en place un logiciel de gestion de nos établissements scolaires. Nous gérons efficacement nos activités scolaires et administratives et avons une vue claire sur notre situation financière.",
            ],
            [
                'name' => 'Moustapha Ndiaye',
                'role' => 'Formation développement web',
                'pole' => 'formations',
                'logo' => null,
                'quote' => "Je cherchais un cours de renforcement en développement web et bases de données. Les formations d'Eden Performances répondaient exactement à mes besoins : aujourd'hui, je suis capable de développer mon propre site web dynamique. Je vous conseille vivement leurs modules.",
            ],
        ];

        foreach ($items as $i => $item) {
            Testimonial::firstOrCreate(['name' => $item['name']], $item + ['rating' => 5, 'position' => $i]);
        }
    }

    private function faqs(): void
    {
        $items = [
            // Générales (accueil + contact)
            [null, "Comment bénéficier des services d'Eden Performances ?", 'Choisissez le service qui vous intéresse et remplissez le formulaire de demande, ou écrivez-nous directement sur WhatsApp. Nous vous répondons rapidement, généralement dans la journée, pour comprendre votre besoin et vous proposer une solution adaptée.'],
            [null, 'Où êtes-vous situés ? Travaillez-vous hors de Dakar ?', "Nos bureaux sont à Fass Delorme, Dakar (Immeuble 63F). Nous travaillons avec des clients partout au Sénégal et à l'étranger : la plupart des échanges, formations et livraisons de projets peuvent se faire à distance."],
            [null, 'Le devis est-il gratuit ?', "Oui. L'étude de votre besoin et le devis sont gratuits et sans engagement. Vous ne payez qu'après avoir validé la proposition."],

            // Sites & applications web
            ['web', "J'ai besoin d'un site web pour mon activité, comment ça se passe ?", 'Nous commençons par un entretien pour comprendre votre activité et vos objectifs, puis nous rédigeons un cahier des charges. Le site est ensuite développé par étapes, avec votre validation à chaque livraison. Nous restons ouverts à toute évolution pour accompagner votre croissance.'],
            ['web', 'Combien coûte un site web ?', 'Le prix dépend du type de site (vitrine, vente en ligne, application sur mesure) et des fonctionnalités retenues. Après un premier échange, vous recevez un devis détaillé et fixe. Nous vous accompagnons du développement à la mise en ligne, avec la sécurité et la maintenance.'],
            ['web', 'Combien de temps faut-il pour créer un site ?', 'Comptez en général 2 à 4 semaines pour un site vitrine et 1 à 3 mois pour une application sur mesure. Le planning précis est fixé dans le devis.'],
            ['web', 'Pourrai-je modifier mon site moi-même ?', "Oui. Chaque site est livré avec un espace d'administration simple, utilisable sur téléphone, et une formation à sa prise en main."],
            ['web', 'Proposez-vous le paiement Wave ou Orange Money ?', 'Oui, nous pouvons intégrer les paiements mobiles et la commande via WhatsApp, selon vos besoins et les conditions des opérateurs.'],

            // Formations
            ['formations', 'Comment se déroulent les formations ?', 'Le pack Office (Word, Excel, PowerPoint, Publisher) se déroule par modules, du niveau débutant au niveau avancé. Les formations en algorithmique, programmation et développement web sont adaptées à votre niveau et à vos objectifs. Toutes privilégient la pratique sur des cas concrets.'],
            ['formations', 'Faut-il un ordinateur ?', "C'est préférable pour pratiquer, notamment pour les formations à distance. Contactez-nous si vous n'en avez pas : nous trouverons une solution."],
            ['formations', 'Formez-vous les équipes en entreprise ?', 'Oui. Nous construisons un programme sur mesure à partir de vos outils et de vos fichiers réels, dans vos locaux ou à distance.'],
            ['formations', 'Comment s\'inscrire ?', 'Remplissez le formulaire de cette page ou écrivez-nous sur WhatsApp. Nous vous rappelons pour évaluer votre niveau et vous proposer les prochaines dates.'],

            // Dashboards Excel
            ['dashboards', "Qu'est-ce qu'un tableau de bord Excel ?", "C'est un fichier Excel qui rassemble vos chiffres importants (ventes, stocks, trésorerie…) sous forme d'indicateurs et de graphiques mis à jour automatiquement. Vous voyez en un coup d'œil où en est votre entreprise."],
            ['dashboards', 'Mes données sont sur des cahiers, est-ce possible ?', 'Oui. Nous vous fournissons des fiches de saisie simples dans Excel ; le tableau de bord se remplit ensuite tout seul.'],
            ['dashboards', 'Faut-il une version particulière d\'Excel ?', "Nos tableaux de bord fonctionnent avec Excel 2016 ou plus récent (y compris Microsoft 365). Nous évitons les macros pour qu'ils restent simples et sûrs."],
            ['dashboards', 'Mes données restent-elles confidentielles ?', 'Oui. Vos fichiers ne sont utilisés que pour construire votre tableau de bord et ne sont jamais partagés. Nous pouvons signer un engagement de confidentialité si vous le souhaitez.'],

        ];

        foreach ($items as $i => [$pole, $question, $answer]) {
            Faq::firstOrCreate(['question' => $question], ['pole' => $pole, 'answer' => $answer, 'position' => $i]);
        }
    }

    private function projects(): void
    {
        Project::firstOrCreate(['slug' => 'restaurant-chez-sarah'], [
            'title' => 'Restaurant Chez Sarah : un système complet de commande en ligne',
            'client' => 'Restaurant Chez Sarah',
            'pole' => 'web',
            'summary' => "Site de commande, back-office, caisse, écran cuisine, application livreurs et WhatsApp intégré : toute l'activité d'un restaurant dakarois réunie dans un seul outil.",
            'url' => 'https://restaurantchezsarah.com',
            'cover' => 'images/realisations/chez-sarah-accueil.jpg',
            'cover_mobile' => 'images/realisations/chez-sarah-menu.jpg',
            'year' => null,
            'is_featured' => true,
            'position' => 0,
            'tags' => ['Laravel', 'Commande en ligne', 'WhatsApp', 'Back-office mobile'],
            'features' => [
                'Site de commande rapide sur téléphone',
                'Back-office : menu, prix, commandes, statistiques',
                'Caisse pour les ventes sur place',
                'Écran cuisine en temps réel',
                'Application dédiée aux livreurs',
                'Notifications et commandes via WhatsApp',
            ],
            'body' => <<<'MD'
## Le besoin

Le Restaurant Chez Sarah recevait ses commandes par téléphone et par messages, notées à la main. Résultat : des oublis, des erreurs d'adresse, aucune vision claire du chiffre d'affaires et une équipe débordée aux heures de pointe.

## Notre solution

Nous avons conçu un **système sur mesure** qui couvre toute la chaîne, de la commande du client jusqu'à la livraison :

- **Site de commande** : le client choisit ses plats depuis son téléphone, indique son adresse et suit sa commande.
- **Back-office** : le gérant modifie le menu, les prix et les disponibilités, et consulte ses ventes en temps réel, même depuis son téléphone.
- **Caisse** : les ventes sur place sont enregistrées dans le même outil que les commandes en ligne.
- **Écran cuisine** : chaque commande validée s'affiche instantanément en cuisine, dans l'ordre de préparation.
- **Espace livreurs** : les livreurs voient leurs courses, l'adresse du client et indiquent quand la commande est livrée.
- **WhatsApp intégré** : confirmations et suivi envoyés automatiquement au client.

## Les résultats

- Fini les commandes perdues : tout est centralisé et horodaté.
- Le gérant suit son activité (ventes, plats les plus vendus, livraisons) en un coup d'œil.
- Une expérience client moderne, qui donne envie de commander à nouveau.

Le site est en ligne sur [restaurantchezsarah.com](https://restaurantchezsarah.com).
MD,
        ]);

        Project::firstOrCreate(['slug' => 'logiciel-gestion-scolaire-keur-khady-niane'], [
            'title' => 'Logiciel de gestion scolaire pour les Ets Keur Khady Niane',
            'client' => 'Ets Keur Khady Niane (Guédiawaye)',
            'pole' => 'web',
            'summary' => "Inscriptions, scolarité, notes et suivi financier : un logiciel de gestion qui simplifie le quotidien administratif d'un groupe scolaire.",
            'url' => null,
            'cover' => null,
            'year' => null,
            'is_featured' => false,
            'position' => 1,
            'tags' => ['Application métier', 'Gestion scolaire', 'Finances'],
            'features' => [
                'Inscriptions et dossiers élèves',
                'Suivi des paiements de scolarité',
                'Gestion administrative des établissements',
                'Vue d\'ensemble de la situation financière',
            ],
            'body' => <<<'MD'
## Le besoin

Les Ets Keur Khady Niane, à Guédiawaye, géraient inscriptions, paiements et suivi administratif sur papier et sur des fichiers dispersés. Difficile d'avoir une vue fiable des encaissements et des impayés.

## Notre solution

Un **logiciel de gestion scolaire** sur mesure, adapté à l'organisation de l'établissement :

- dossiers élèves et inscriptions centralisés ;
- suivi des frais de scolarité et des impayés ;
- outils pour le travail administratif quotidien ;
- tableau de bord financier pour la direction.

## Les résultats

La direction gère efficacement ses activités scolaires et administratives et dispose d'une vue claire et à jour de sa situation financière.
MD,
        ]);
    }
}
