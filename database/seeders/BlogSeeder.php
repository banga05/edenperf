<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Database\Seeder;

/**
 * Catégories et premiers articles du blog (à relire / adapter au back-office).
 * Non destructif : ne recrée rien de ce qui existe déjà.
 */
class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $cats = [];
        foreach ([
            ['excel-tableaux-de-bord', 'Excel & tableaux de bord', 'Astuces Excel et tableaux de bord pour piloter votre PME.'],
            ['sites-web-digital', 'Sites web & digital', 'Sites, vente en ligne, WhatsApp : bien utiliser le numérique pour votre activité.'],
            ['formation', 'Formation', 'Conseils pour se former et faire monter en compétences vos équipes.'],
            ['actualites', 'Actualités', "Les nouvelles d'Eden Performances."],
        ] as $i => [$slug, $name, $description]) {
            $cats[$slug] = PostCategory::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description, 'position' => $i]);
        }

        $posts = [
            [
                'slug' => 'tableau-de-bord-excel-5-indicateurs-pme',
                'category' => 'excel-tableaux-de-bord',
                'pole' => 'dashboards',
                'featured' => true,
                'days' => 3,
                'cover' => 'images/photos/dashboards.jpg',
                'cover_alt' => 'Gérante analysant un tableau de bord sur son ordinateur',
                'title' => 'Tableau de bord Excel : les 5 indicateurs à suivre chaque mois dans une PME',
                'excerpt' => "Chiffre d'affaires, marge, stock, trésorerie, impayés : les cinq chiffres qui permettent de savoir en un coup d'œil si votre entreprise va dans la bonne direction.",
                'body' => <<<'MD'
Beaucoup de gérants connaissent leur activité « au feeling ». C'est précieux, mais insuffisant quand l'entreprise grandit : un mois chargé peut cacher une marge en baisse, un stock qui dort ou des clients qui tardent à payer. Un **tableau de bord** rassemble les quelques chiffres qui comptent, au même endroit, mis à jour régulièrement.

## 1. Le chiffre d'affaires, comparé

Le chiffre d'affaires seul ne dit pas grand-chose. Comparez-le **au même mois de l'année précédente** et **à votre objectif**. Une baisse ponctuelle n'est pas grave ; trois mois de suite, c'est un signal.

> Astuce : découpez-le par produit, par point de vente ou par commercial pour voir d'où vient la croissance… ou la baisse.

## 2. La marge brute

Vendre plus ne sert à rien si chaque vente rapporte moins. La marge brute (prix de vente moins coût d'achat) indique ce qu'il reste vraiment pour payer les charges. Suivez-la **en pourcentage** : elle révèle les hausses de prix fournisseurs non répercutées.

## 3. Le stock et sa rotation

Un stock trop faible fait perdre des ventes ; un stock trop élevé immobilise de l'argent. Repérez :

- les produits **en rupture** ou proches de l'être ;
- les produits **qui ne se vendent plus** depuis plusieurs semaines ;
- la **valeur totale** du stock, à comparer à vos ventes mensuelles.

## 4. La trésorerie prévisionnelle

La question n'est pas « combien ai-je aujourd'hui ? » mais « combien aurai-je à la fin du mois, une fois les salaires, le loyer et les fournisseurs payés ? ». Une simple prévision sur les quatre prochaines semaines évite les mauvaises surprises.

## 5. Les impayés clients

Chaque facture non payée est un prêt gratuit que vous faites à votre client. Listez les factures en retard, leur montant et leur ancienneté, et **relancez systématiquement** au-delà d'un délai fixé (par exemple 30 jours).

## Par où commencer ?

Inutile de tout mettre en place d'un coup. Commencez par **deux ou trois indicateurs**, alimentés à partir de ce que vous avez déjà (fichiers Excel, cahier de ventes, logiciel de caisse). L'essentiel est la régularité : un tableau de bord consulté chaque semaine vaut mieux qu'un outil parfait que personne n'ouvre.

Vous souhaitez un tableau de bord construit à partir de vos propres fichiers ? C'est exactement ce que nous faisons : **devis gratuit**, et formation pour que vous soyez autonome.
MD,
            ],
            [
                'slug' => 'site-vitrine-boutique-en-ligne-ou-application',
                'category' => 'sites-web-digital',
                'pole' => 'web',
                'featured' => false,
                'days' => 10,
                'cover' => 'images/photos/web.jpg',
                'cover_alt' => "Équipe en réunion de projet autour d'ordinateurs portables",
                'title' => 'Site vitrine, boutique en ligne ou application : que choisir pour votre activité ?',
                'excerpt' => "Trois types de projets web, trois budgets et trois objectifs différents. Le bon choix dépend d'abord de ce que vous voulez que vos clients fassent.",
                'body' => <<<'MD'
« Il me faut un site » : c'est souvent le point de départ. Mais derrière ce mot se cachent des projets très différents. Avant de parler technique ou budget, posez-vous une question simple : **qu'est-ce que je veux que mes clients fassent ?**

## Le site vitrine : être trouvé et rassurer

Le site vitrine présente votre entreprise, vos services, vos réalisations et vos coordonnées. Il sert à :

- être trouvé sur Google quand on cherche votre métier dans votre ville ;
- rassurer un client qui a entendu parler de vous ;
- recevoir des demandes de devis ou des messages WhatsApp.

C'est la bonne option pour la plupart des prestataires de services, cabinets, écoles, artisans.

## La vente ou la commande en ligne : vendre sans être là

Si vos clients peuvent acheter directement (restaurant, boutique, pharmacie, épicerie…), un site de commande leur permet de choisir, de payer (Wave, Orange Money, à la livraison) ou de commander via WhatsApp, à toute heure.

Points à prévoir : la mise à jour du catalogue et des prix, la gestion des commandes, la livraison. Un **back-office simple**, utilisable sur téléphone, est indispensable.

## L'application métier : mieux travailler en interne

Ici, l'objectif n'est pas d'attirer des clients mais de **gagner du temps** : gestion des stocks, de la caisse, des élèves, des livreurs, des rendez-vous… L'outil est construit autour de votre façon de travailler, et remplace cahiers et fichiers dispersés.

## Comment décider ?

1. Listez ce que vos clients (ou vos équipes) doivent pouvoir faire.
2. Classez ces besoins : indispensable, utile, « plus tard ».
3. Démarrez par l'indispensable : un projet peut évoluer par étapes.

Beaucoup de projets combinent d'ailleurs les trois : une vitrine pour être trouvé, la commande en ligne pour vendre, et un back-office pour gérer.

Vous hésitez ? Décrivez-nous votre activité : nous vous conseillons gratuitement sur la solution la plus adaptée.
MD,
            ],
            [
                'slug' => 'excel-7-fonctions-qui-font-gagner-du-temps',
                'category' => 'formation',
                'pole' => 'formations',
                'featured' => false,
                'days' => 18,
                'cover' => 'images/photos/formations.jpg',
                'cover_alt' => 'Formatrice accompagnant un apprenant sur ordinateur',
                'title' => 'Excel au travail : 7 fonctions qui font gagner des heures chaque semaine',
                'excerpt' => 'SOMME.SI, RECHERCHEX, tableaux croisés dynamiques… Ces outils simples transforment des heures de calcul manuel en quelques secondes.',
                'body' => <<<'MD'
Excel est installé sur presque tous les ordinateurs de bureau, mais la plupart des utilisateurs n'en exploitent qu'une petite partie. Voici sept fonctions faciles à apprendre qui changent vraiment le quotidien.

## 1. Les tableaux (Ctrl + T)

Transformez votre liste en **tableau** : les formules se recopient toutes seules, les filtres apparaissent, et vos graphiques se mettent à jour quand vous ajoutez des lignes.

## 2. SOMME.SI et SOMME.SI.ENS

Additionner les ventes d'un seul produit, d'un seul mois ou d'un seul vendeur, sans filtrer à la main :

`=SOMME.SI.ENS(Montant; Produit; "Riz"; Mois; "Janvier")`

## 3. NB.SI

Compter combien de fois une valeur apparaît : nombre de commandes d'un client, nombre de factures « impayées »…

## 4. RECHERCHEX (ou RECHERCHEV)

Retrouver automatiquement le prix d'un article, le téléphone d'un client ou le nom d'un produit à partir de son code. Fini les copier-coller entre deux fichiers.

## 5. Le tableau croisé dynamique

L'outil le plus puissant d'Excel : en quelques clics, il résume des milliers de lignes par mois, par produit, par client. C'est la base de tout tableau de bord.

## 6. La mise en forme conditionnelle

Colorer automatiquement les stocks bas en rouge, les retards de paiement en orange, les objectifs atteints en vert. L'information importante saute aux yeux.

## 7. La validation des données

Proposer une liste déroulante au lieu d'une saisie libre : plus de fautes de frappe (« Dakar », « dakar », « Dkr »…), donc des calculs justes.

## Pour aller plus loin

Ces fonctions s'apprennent en quelques heures, à condition de **pratiquer sur vos propres fichiers**. C'est le principe de nos formations Excel : du niveau débutant aux tableaux de bord, en petit groupe, en entreprise ou à distance.
MD,
            ],
        ];

        foreach ($posts as $p) {
            Post::firstOrCreate(['slug' => $p['slug']], [
                'post_category_id' => $cats[$p['category']]->id,
                'pole' => $p['pole'],
                'title' => $p['title'],
                'excerpt' => $p['excerpt'],
                'body' => $p['body'],
                'cover' => $p['cover'],
                'cover_alt' => $p['cover_alt'],
                'is_featured' => $p['featured'],
                'published_at' => now()->subDays($p['days'])->setTime(9, 0),
            ]);
        }
    }
}
