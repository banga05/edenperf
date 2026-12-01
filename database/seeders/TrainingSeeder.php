<?php

namespace Database\Seeders;

use App\Models\Training;
use Illuminate\Database\Seeder;

/**
 * Catalogue de départ, repris des offres du pôle Formations.
 * Volontairement SANS prix, durée ni dates : à compléter au back-office.
 * Non destructif : ne recrée rien de ce qui existe déjà.
 */
class TrainingSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'slug' => 'excel-tableaux-de-bord-pme',
                'title' => 'Excel : tableaux de bord pour PME',
                'icon' => 'chart',
                'level' => 'intermediaire',
                'cover' => 'images/photos/dashboards.jpg',
                'featured' => true,
                'summary' => 'Construire des tableaux de bord clairs pour suivre ventes, stocks et trésorerie à partir de vos propres fichiers.',
                'objectives' => [
                    'Organiser des données propres et faciles à analyser',
                    'Utiliser les formules clés (SOMME.SI.ENS, RECHERCHEX…)',
                    'Créer des tableaux croisés dynamiques',
                    'Construire un tableau de bord lisible avec graphiques',
                ],
                'audience' => "Gérants, comptables, assistants et toute personne qui suit l'activité d'une entreprise dans Excel.",
                'prerequisites' => "Connaître les bases d'Excel (saisie, formules simples).",
                'description' => "## Module 1 : des données bien organisées\n\n- Tableaux Excel, validation des données, listes déroulantes\n\n## Module 2 : les formules indispensables\n\n- SOMME.SI.ENS, NB.SI, RECHERCHEX, fonctions de date\n\n## Module 3 : analyser\n\n- Tableaux croisés dynamiques, segments, regroupements\n\n## Module 4 : le tableau de bord\n\n- Indicateurs, graphiques, mise en forme conditionnelle\n- Mise en pratique sur vos fichiers",
            ],
            [
                'slug' => 'pack-office-word-excel-powerpoint',
                'title' => 'Pack Office : Word, Excel, PowerPoint',
                'icon' => 'layout',
                'level' => 'tous',
                'cover' => null,
                'featured' => false,
                'summary' => 'Maîtriser les outils du bureau par modules, du niveau débutant au niveau avancé, avec des exercices tirés du quotidien professionnel.',
                'objectives' => [
                    'Rédiger et mettre en page des documents professionnels avec Word',
                    'Créer des tableaux et calculs fiables avec Excel',
                    'Concevoir des présentations claires avec PowerPoint',
                ],
                'audience' => 'Débutants, étudiants, salariés et demandeurs d\'emploi.',
                'prerequisites' => 'Savoir utiliser un ordinateur (clavier, souris).',
                'description' => "## Word\n\n- Mise en forme, styles, tableaux, publipostage\n\n## Excel\n\n- Saisie, formules, mise en forme, graphiques\n\n## PowerPoint\n\n- Diapositives, thèmes, animations, présentation orale",
            ],
            [
                'slug' => 'algorithmique-et-programmation',
                'title' => 'Algorithmique et programmation',
                'icon' => 'code',
                'level' => 'debutant',
                'cover' => 'images/photos/formations.jpg',
                'featured' => false,
                'summary' => 'Apprendre à raisonner comme un développeur et écrire ses premiers programmes, à son rythme.',
                'objectives' => [
                    'Décomposer un problème en étapes (algorithme)',
                    'Comprendre variables, conditions, boucles et fonctions',
                    'Écrire et corriger ses premiers programmes',
                ],
                'audience' => 'Étudiants, reconversions, curieux qui veulent se lancer dans le développement.',
                'prerequisites' => 'Aucun.',
                'description' => null,
            ],
            [
                'slug' => 'developpement-web',
                'title' => 'Développement web : créer son site dynamique',
                'icon' => 'device',
                'level' => 'intermediaire',
                'cover' => null,
                'featured' => false,
                'summary' => 'HTML, CSS, PHP et bases de données : créer étape par étape un site web dynamique.',
                'objectives' => [
                    'Structurer et mettre en forme des pages (HTML, CSS)',
                    'Rendre un site dynamique avec PHP',
                    'Enregistrer et afficher des données (MySQL)',
                    'Mettre un site en ligne',
                ],
                'audience' => 'Personnes ayant des bases en programmation qui veulent créer des sites.',
                'prerequisites' => 'Bases en algorithmique ou en programmation.',
                'description' => null,
            ],
            [
                'slug' => 'bases-de-donnees-sql',
                'title' => 'Bases de données et SQL',
                'icon' => 'database',
                'level' => 'intermediaire',
                'cover' => null,
                'featured' => false,
                'summary' => 'Concevoir, interroger et administrer une base de données pour vos applications ou votre activité.',
                'objectives' => [
                    'Concevoir un modèle de données simple',
                    'Écrire des requêtes SQL (sélection, jointures, regroupements)',
                    'Gérer les sauvegardes et les droits d\'accès',
                ],
                'audience' => 'Développeurs débutants, gestionnaires de données, étudiants.',
                'prerequisites' => 'Être à l\'aise avec l\'ordinateur ; des bases en Excel sont un plus.',
                'description' => null,
            ],
        ];

        foreach ($items as $i => $t) {
            Training::firstOrCreate(['slug' => $t['slug']], [
                'pole' => 'formations',
                'title' => $t['title'],
                'summary' => $t['summary'],
                'description' => $t['description'],
                'objectives' => $t['objectives'],
                'audience' => $t['audience'],
                'prerequisites' => $t['prerequisites'],
                'level' => $t['level'],
                'icon' => $t['icon'],
                'cover' => $t['cover'],
                'is_featured' => $t['featured'],
                'is_published' => true,
                'position' => $i,
            ]);
        }
    }
}
