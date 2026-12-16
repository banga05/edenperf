<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Faq;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Pole;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\QuoteRequest;
use App\Models\Registration;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * Journal d'activité : qui a fait quoi, quand, et ce qui a changé (avant → après).
 */
class Audit
{
    /** Champs jamais enregistrés (techniques ou sensibles). */
    public const IGNORED = [
        'id', 'created_at', 'updated_at', 'password', 'remember_token',
        'last_login_at', 'last_login_ip', 'last_login_agent', 'reminder_sent_at', 'ip', 'user_agent',
    ];

    /** Nom lisible du module selon le modèle. */
    public const MODULES = [
        User::class => 'Utilisateurs',
        Role::class => 'Rôles',
        Permission::class => 'Permissions',
        Pole::class => 'Pôles',
        Post::class => 'Publications',
        PostCategory::class => 'Catégories d\'articles',
        Training::class => 'Formations',
        TrainingSession::class => 'Sessions de formation',
        Project::class => 'Réalisations',
        Testimonial::class => 'Témoignages',
        Faq::class => 'Questions fréquentes',
        QuoteRequest::class => 'Demandes de devis',
        Registration::class => 'Inscriptions',
        Order::class => 'Commandes',
        Setting::class => 'Paramètres',
    ];

    /** Libellés des champs les plus courants. */
    public const FIELDS = [
        'name' => 'Nom', 'title' => 'Titre', 'email' => 'E-mail', 'phone' => 'Téléphone', 'job_title' => 'Fonction',
        'role_id' => 'Rôle', 'is_active' => 'Compte actif', 'is_published' => 'Visible sur le site', 'is_featured' => 'Mis en avant',
        'status' => 'Statut', 'slug' => 'Adresse', 'excerpt' => 'Résumé', 'summary' => 'Résumé', 'body' => 'Texte',
        'description' => 'Description', 'price' => 'Prix', 'position' => 'Ordre', 'pole' => 'Pôle', 'color' => 'Couleur',
        'published_at' => 'Date de publication', 'question' => 'Question', 'answer' => 'Réponse', 'quote' => 'Témoignage',
        'seats' => 'Places', 'starts_on' => 'Début', 'ends_on' => 'Fin', 'participants' => 'Participants',
        'training_session_id' => 'Session', 'remind_at' => 'Relance', 'remind_note' => 'Motif de relance',
        'value' => 'Valeur', 'key' => 'Réglage', 'photo' => 'Photo', 'cover' => 'Image', 'image' => 'Image',
        'activated_at' => 'Activation', 'permissions' => 'Permissions',
    ];

    public static function log(string $action, ?Model $subject = null, ?array $changes = null, ?string $label = null, ?string $module = null): void
    {
        try {
            // Connexion / déconnexion : l'auteur est le compte concerné
            $user = auth()->user() ?? (in_array($action, ['login', 'logout'], true) ? $subject : null);
            $request = request();
            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? ($subject && in_array($action, ['created'], true) ? 'Visiteur du site' : null),
                'action' => $action,
                'module' => $module ?? ($subject ? (self::MODULES[$subject::class] ?? class_basename($subject)) : null),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => Str::limit($label ?? ($subject ? self::label($subject) : ''), 180, '…'),
                'changes' => $changes ?: null,
                'ip' => $request?->ip(),
                'user_agent' => Str::limit((string) $request?->userAgent(), 250, ''),
            ]);
        } catch (Throwable) {
            // Le journal ne doit jamais empêcher une action de s'enregistrer
        }
    }

    /** Enregistre une création / modification / suppression de modèle. */
    public static function model(string $action, Model $model): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return; // installation, seeders, tâches planifiées : pas de bruit dans le journal
        }

        $changes = null;
        if ($action === 'updated') {
            $dirty = array_diff_key($model->getChanges(), array_flip(array_merge(self::IGNORED, $model->auditIgnored ?? [])));
            if (! $dirty) {
                return;
            }
            $changes = [];
            foreach ($dirty as $field => $new) {
                $changes[$field] = [self::format($model->getOriginal($field)), self::format($new)];
            }
        }

        self::log($action, $model, $changes);
    }

    public static function label(Model $model): string
    {
        if (method_exists($model, 'auditLabel')) {
            return (string) $model->auditLabel();
        }

        return (string) ($model->name ?? $model->title ?? $model->question ?? $model->key ?? ('n° '.$model->getKey()));
    }

    public static function fieldLabel(string $field): string
    {
        return self::FIELDS[$field] ?? Str::of($field)->replace('_', ' ')->ucfirst()->toString();
    }

    /** Valeur lisible et courte pour le journal. */
    public static function format(mixed $value): mixed
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? 'Oui' : 'Non',
            $value instanceof \DateTimeInterface => $value->format('d/m/Y H:i'),
            is_array($value) => Str::limit(json_encode($value, JSON_UNESCAPED_UNICODE), 200, '…'),
            is_string($value) && strlen($value) > 200 => Str::limit(strip_tags($value), 200, '…'),
            default => $value,
        };
    }
}
