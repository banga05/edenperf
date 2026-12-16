<?php

namespace App\Support;

/**
 * Catalogue des permissions du back-office (source de vérité côté code).
 * Chaque permission est vérifiée dans les routes (middleware « can:slug ») et dans les vues (@can).
 * Le nom et la description restent modifiables au back-office (page Permissions).
 *
 * Catégorie => [icône, explication, [slug => [nom, description]]]
 */
class PermissionCatalog
{
    public const CATEGORIES = [
        'Demandes de devis' => ['chat', 'Demandes reçues par le site et leur suivi', [
            'devis-voir' => ['Voir les demandes', 'Consulter la liste et les fiches des demandes de devis.'],
            'devis-traiter' => ['Traiter les demandes', 'Changer le statut, ajouter des notes, programmer des relances, envoyer les messages.'],
            'devis-supprimer' => ['Supprimer des demandes', 'Supprimer définitivement une demande et son historique.'],
        ]],
        'Commandes' => ['cart', 'Ventes de modèles Excel et paiements', [
            'commandes-voir' => ['Voir les commandes', 'Consulter les ventes de modèles et leur paiement.'],
            'commandes-gerer' => ['Gérer les commandes', 'Confirmer un paiement reçu, renvoyer le lien de téléchargement, annuler une commande.'],
        ]],
        'Inscriptions' => ['users', 'Inscriptions aux formations', [
            'inscriptions-voir' => ['Voir les inscriptions', 'Consulter la liste et les fiches des inscriptions.'],
            'inscriptions-traiter' => ['Traiter les inscriptions', 'Changer le statut, la session, les notes et les relances.'],
            'inscriptions-exporter' => ['Exporter les participants', 'Télécharger la liste Excel des participants d\'une session.'],
            'inscriptions-supprimer' => ['Supprimer des inscriptions', 'Supprimer définitivement une inscription.'],
        ]],
        'Formations' => ['academic', 'Catalogue, sessions et dates', [
            'formations-voir' => ['Voir le catalogue', 'Consulter les formations et leurs sessions.'],
            'formations-gerer' => ['Gérer les formations', 'Créer et modifier les formations, ajouter ou modifier des sessions.'],
            'formations-supprimer' => ['Supprimer des formations', 'Supprimer une formation ou une session.'],
        ]],
        'Publications' => ['book', 'Articles du blog', [
            'publications-voir' => ['Voir les articles', 'Consulter les articles, brouillons compris.'],
            'publications-gerer' => ['Rédiger et publier', 'Créer, modifier, programmer et publier des articles ; gérer les catégories.'],
            'publications-supprimer' => ['Supprimer des articles', 'Supprimer définitivement un article.'],
        ]],
        'Contenu du site' => ['layout', 'Pages et éléments affichés sur le site', [
            'pages-gerer' => ['Pages du site', 'Modifier les textes et photos des pages (accueil, contact…).'],
            'poles-gerer' => ['Pôles', 'Créer, modifier et masquer les pôles d\'activité.'],
            'realisations-gerer' => ['Réalisations', 'Gérer le portfolio.'],
            'temoignages-gerer' => ['Témoignages', 'Gérer les avis clients.'],
            'faq-gerer' => ['Questions fréquentes', 'Gérer la FAQ.'],
            'modeles-gerer' => ['Modèles Excel', 'Ajouter, modifier, fixer le prix et masquer les modèles à télécharger.'],
            'mediatheque-gerer' => ['Médiathèque', 'Envoyer des images, les retrouver et supprimer celles qui ne servent plus.'],
        ]],
        'Paramètres' => ['wrench', 'Réglages généraux du site', [
            'parametres-gerer' => ['Paramètres du site', 'Coordonnées, chiffres clés, alertes e-mail, messages tout prêts.'],
        ]],
        'Utilisateurs' => ['users', 'Comptes de l\'équipe', [
            'utilisateurs-voir' => ['Voir les utilisateurs', 'Consulter la liste et les fiches des comptes.'],
            'utilisateurs-gerer' => ['Gérer les utilisateurs', 'Inviter, modifier, changer le rôle, désactiver, envoyer un lien de mot de passe.'],
            'utilisateurs-supprimer' => ['Supprimer des utilisateurs', 'Supprimer définitivement un compte.'],
        ]],
        'Rôles & permissions' => ['shield', 'Droits d\'accès', [
            'roles-voir' => ['Voir les rôles', 'Consulter les rôles et le catalogue des permissions.'],
            'roles-gerer' => ['Gérer les rôles', 'Créer, modifier, supprimer des rôles et leur attribuer des permissions.'],
        ]],
        'Journal' => ['clock', 'Traçabilité', [
            'journal-voir' => ['Voir le journal d\'activité', 'Consulter et exporter qui a fait quoi dans le back-office.'],
        ]],
    ];

    /** Rôles créés à l'installation (modifiables ensuite, sauf Administrateur). */
    public const DEFAULT_ROLES = [
        'admin' => ['Administrateur', 'Accès complet à tout le back-office, y compris les utilisateurs et les rôles.', 'accent', true, []],
        'commercial' => ['Commercial', 'Suit les demandes de devis et les ventes : appels, relances, messages.', 'brand', false, ['devis-voir', 'devis-traiter', 'commandes-voir', 'commandes-gerer']],
        'formation' => ['Responsable formations', 'Gère le catalogue, les sessions et les inscriptions.', 'green', false,
            ['inscriptions-voir', 'inscriptions-traiter', 'inscriptions-exporter', 'formations-voir', 'formations-gerer']],
        'redacteur' => ['Rédacteur', 'Écrit les articles et met à jour le contenu du site.', 'violet', false,
            ['publications-voir', 'publications-gerer', 'pages-gerer', 'realisations-gerer', 'temoignages-gerer', 'faq-gerer', 'modeles-gerer', 'mediatheque-gerer']],
    ];

    /** Couleurs proposées pour un rôle : clé => [fond doux, texte, plein]. */
    public const COLORS = [
        'brand' => ['bg-brand-50', 'text-brand-700', 'bg-brand-600'],
        'accent' => ['bg-accent-50', 'text-accent-700', 'bg-accent-500'],
        'green' => ['bg-green-50', 'text-green-700', 'bg-green-600'],
        'violet' => ['bg-violet-50', 'text-violet-700', 'bg-violet-600'],
        'amber' => ['bg-amber-50', 'text-amber-800', 'bg-amber-500'],
        'rose' => ['bg-rose-50', 'text-rose-700', 'bg-rose-600'],
        'cyan' => ['bg-cyan-50', 'text-cyan-700', 'bg-cyan-600'],
        'slate' => ['bg-slate-100', 'text-slate-700', 'bg-slate-600'],
    ];

    /** @return array<string, array{0: string, 1: string, 2: string}> slug => [nom, description, catégorie] */
    public static function flat(): array
    {
        $out = [];
        foreach (self::CATEGORIES as $category => [, , $perms]) {
            foreach ($perms as $slug => [$name, $description]) {
                $out[$slug] = [$name, $description, $category];
            }
        }

        return $out;
    }

    public static function color(?string $key): array
    {
        return self::COLORS[$key] ?? self::COLORS['slate'];
    }
}
