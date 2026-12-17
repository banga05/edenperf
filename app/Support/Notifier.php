<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\BackOfficeNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Notifications du back-office (cloche). Chaque type est réservé aux personnes
 * qui ont la permission correspondante, et chacun peut désactiver un type (Mon compte → Notifications).
 */
class Notifier
{
    /** Type => [libellé, explication, groupe, icône, ton, permission requise] */
    public const TYPES = [
        'quote.new' => ['Nouvelle demande de devis', 'Un visiteur a envoyé une demande depuis le site.', 'Clients', 'chat', 'accent', 'devis-voir'],
        'quote.reminder' => ['Relance de devis à faire', 'Une relance programmée sur une demande arrive à échéance.', 'Clients', 'bell', 'amber', 'devis-traiter'],
        'order.new' => ['Nouvelle commande de modèle', 'Un visiteur a commandé un modèle Excel payant.', 'Clients', 'cart', 'accent', 'commandes-voir'],
        'review.new' => ['Nouvel avis client', 'Un client a laissé un avis : à relire puis mettre en ligne.', 'Contenu du site', 'star', 'accent', 'temoignages-gerer'],
        'estimate.accepted' => ['Devis accepté', 'Un client a accepté un devis en ligne.', 'Clients', 'check', 'green', 'devis-voir'],
        'estimate.refused' => ['Devis refusé', 'Un client a refusé un devis en ligne.', 'Clients', 'x', 'red', 'devis-voir'],
        'order.unpaid' => ['Commande non payée', 'Une commande de modèle attend toujours son paiement : à relancer.', 'Clients', 'clock', 'amber', 'commandes-voir'],
        'registration.unpaid' => ['Inscription non payée', 'Un participant n\'a pas encore réglé son inscription : à relancer.', 'Formations', 'clock', 'amber', 'inscriptions-voir'],
        'order.paid' => ['Paiement reçu', 'Le paiement d\'une commande est confirmé et le modèle envoyé.', 'Clients', 'banknotes', 'green', 'commandes-voir'],
        'registration.new' => ['Nouvelle inscription', 'Quelqu\'un s\'est inscrit à une formation.', 'Formations', 'academic', 'green', 'inscriptions-voir'],
        'registration.paid' => ['Paiement d\'une formation reçu', 'Un participant a réglé son inscription (totalité ou acompte).', 'Formations', 'banknotes', 'green', 'inscriptions-voir'],
        'registration.waitlist' => ['Inscription en liste d\'attente', 'Une session étant complète, l\'inscription est en attente.', 'Formations', 'clock', 'amber', 'inscriptions-voir'],
        'registration.reminder' => ['Relance d\'inscription à faire', 'Une relance programmée sur une inscription arrive à échéance.', 'Formations', 'bell', 'amber', 'inscriptions-traiter'],
        'session.full' => ['Session complète', 'Toutes les places d\'une session sont prises.', 'Formations', 'users', 'violet', 'formations-voir'],
        'user.activated' => ['Compte activé', 'Une personne invitée a choisi son mot de passe.', 'Équipe & sécurité', 'check', 'green', 'utilisateurs-voir'],
        'user.invited' => ['Nouveau membre invité', 'Un membre de l\'équipe a été invité.', 'Équipe & sécurité', 'mail', 'brand', 'utilisateurs-voir'],
        'user.deactivated' => ['Compte désactivé ou réactivé', 'Un compte de l\'équipe a été désactivé ou réactivé.', 'Équipe & sécurité', 'x', 'slate', 'utilisateurs-voir'],
        'role.updated' => ['Droits d\'un rôle modifiés', 'Les permissions d\'un rôle ont changé.', 'Équipe & sécurité', 'shield', 'brand', 'roles-voir'],
        'security.login_failed' => ['Tentatives de connexion suspectes', 'Plusieurs mots de passe erronés pour un même compte.', 'Équipe & sécurité', 'shield', 'red', 'journal-voir'],
    ];

    /** Classes de couleur par ton : [pastille, icône] */
    public const TONES = [
        'accent' => 'bg-accent-50 text-accent-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'green' => 'bg-green-50 text-green-600',
        'violet' => 'bg-violet-50 text-violet-600',
        'brand' => 'bg-brand-50 text-brand-700',
        'slate' => 'bg-slate-100 text-slate-500',
        'red' => 'bg-red-50 text-red-600',
    ];

    /**
     * Envoie une notification à toutes les personnes concernées
     * (bonne permission, compte actif, type non désactivé, sauf l'auteur de l'action).
     */
    public static function send(string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        if (! isset(self::TYPES[$type])) {
            return;
        }

        try {
            $actor = auth()->id();
            $recipients = User::query()->with('role.permissions')->where('is_active', true)->whereNotNull('activated_at')
                ->when($actor, fn ($q) => $q->whereKeyNot($actor))
                ->get()
                ->filter(fn (User $u) => $u->wantsNotification($type));

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new BackOfficeNotification($type, $title, $body, $url));
            }
        } catch (Throwable) {
            // Une notification ne doit jamais empêcher l'action principale
        }
    }

    /** Types que cette personne peut recevoir (selon ses permissions), groupés. */
    public static function typesFor(User $user): array
    {
        return collect(self::TYPES)->filter(fn ($t) => $user->hasPermission($t[5]))->groupBy(fn ($t) => $t[2], true)->all();
    }

    public static function meta(string $type): array
    {
        return self::TYPES[$type] ?? ['Notification', '', 'Autre', 'bell', 'slate', null];
    }
}
